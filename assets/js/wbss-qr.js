(function () {
	'use strict';

	function multiply(a, b) {
		let result = 0;
		while (b) {
			if (b & 1) result ^= a;
			a = (a << 1) ^ ((a & 128) ? 0x11d : 0);
			b >>= 1;
		}
		return result;
	}

	function parity(block) {
		const generator = [1];
		let root = 1;
		for (let i = 0; i < 18; i++) {
			generator.push(0);
			for (let j = i + 1; j > 0; j--) generator[j] ^= multiply(generator[j - 1], root);
			root = multiply(root, 2);
		}
		const data = block.concat(Array(18).fill(0));
		block.forEach((_, i) => {
			const lead = data[i];
			generator.forEach((term, j) => { data[i + j] ^= multiply(term, lead); });
		});
		return data.slice(block.length);
	}

	function codewords(text) {
		const bytes = [64 | (text.length >> 4)];
		let carry = text.length << 4;
		for (const char of text) {
			const value = char.charCodeAt(0);
			bytes.push((carry & 255) | (value >> 4));
			carry = value << 4;
		}
		bytes.push(carry & 255);
		for (let i = 0; bytes.length < 136; i++) bytes.push(i % 2 ? 17 : 236);
		const left = bytes.slice(0, 68);
		const right = bytes.slice(68);
		left.push(...parity(left));
		right.push(...parity(right));
		return left.flatMap((byte, i) => [byte, right[i]]);
	}

	function matrix(text) {
		const size = 41;
		const cells = Array.from({ length: size }, () => Array(size).fill(null));
		for (let i = 0; i < size; i++) cells[i][6] = cells[6][i] = !(i % 2);
		for (const [x, y] of [[3, 3], [37, 3], [3, 37], [34, 34]]) {
			const alignment = x === 34;
			const radius = alignment ? 2 : 4;
			for (let dy = -radius; dy <= radius; dy++) {
				for (let dx = -radius; dx <= radius; dx++) {
					if (!cells[y + dy] || x + dx < 0 || x + dx >= size) continue;
					const d = Math.max(Math.abs(dx), Math.abs(dy));
					cells[y + dy][x + dx] = alignment ? d !== 1 : d !== 2 && d !== 4;
				}
			}
		}
		for (let i = 0; i < 15; i++) {
			const dark = Boolean(0x77c4 & (1 << i));
			if (i < 8) cells[i < 6 ? i : i + 1][8] = cells[8][40 - i] = dark;
			else cells[8][i === 8 ? 7 : 14 - i] = cells[26 + i][8] = dark;
		}
		cells[33][8] = true;
		const data = codewords(text);
		let bit = 0;
		let up = true;
		for (let col = 40; col > 0; col -= 2) {
			if (col === 6) col--;
			for (let row = 0; row < size; row++) {
				const y = up ? 40 - row : row;
				for (let x = col; x >= col - 1; x--) {
					if (cells[y][x] !== null) continue;
					const dark = Boolean(data[bit >> 3] & (128 >> (bit % 8)));
					cells[y][x] = dark !== ((x + y) % 2 === 0);
					bit++;
				}
			}
			up = !up;
		}
		return cells;
	}

	window.wbssDrawQr = function (canvas, key, account) {
		const label = encodeURIComponent(account.replace(/:/g, '-'));
		const uri = 'otpauth://totp/BotSentry:' + label + '?secret=' + key + '&issuer=BotSentry';
		if (uri.length > 134 || !/^[A-Z2-7]{32}$/.test(key)) return false;
		const ctx = canvas.getContext('2d');
		if (!ctx) return false;
		canvas.width = canvas.height = 294;
		ctx.fillStyle = '#fff';
		ctx.fillRect(0, 0, 294, 294);
		ctx.fillStyle = '#000';
		matrix(uri).forEach((row, y) => row.forEach((dark, x) => {
			if (dark) ctx.fillRect((x + 4) * 6, (y + 4) * 6, 6, 6);
		}));
		return true;
	};
})();
