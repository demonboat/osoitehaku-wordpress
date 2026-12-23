(() => {
	const { __, sprintf } = window.wp.i18n;
	const { url, nonce, chunkBytes } = window.osoitehakuAdmin;
	const byId = (id) => document.getElementById(`osoitehaku-${id}`);
	const NEWLINE = 10;

	let file;
	let delimiter;
	let rows = [];
	let running = false;

	/** Read up to one chunk and cut it after the last complete line. */
	async function readLines(start) {
		const bytes = new Uint8Array(await file.slice(start, start + chunkBytes).arrayBuffer());
		if (start + bytes.length >= file.size) {
			return bytes;
		}
		const end = bytes.lastIndexOf(NEWLINE) + 1;
		if (!end) {
			throw new Error(__('This does not look like a CSV file: no line breaks found.', 'osoitehaku'));
		}
		return bytes.subarray(0, end);
	}

	function decode(bytes) {
		try {
			return new TextDecoder('utf-8', { fatal: true }).decode(bytes);
		} catch {
			return new TextDecoder('windows-1252').decode(bytes);
		}
	}

	function parseLine(line) {
		const columns = [''];
		let quoted = false;
		for (let i = 0; i < line.length; i++) {
			const char = line[i];
			if (char === '"' && quoted && line[i + 1] === '"') {
				columns[columns.length - 1] += '"';
				i++;
			} else if (char === '"') {
				quoted = !quoted;
			} else if (char === delimiter && !quoted) {
				columns.push('');
			} else {
				columns[columns.length - 1] += char;
			}
		}
		return columns;
	}

	function showPreview() {
		const header = byId('header').checked;
		const names = header ? rows[0] : [];
		const [first = [], second = []] = header ? rows.slice(1) : rows;
		const count = Math.max(names.length, first.length, second.length);

		byId('columns').replaceChildren(...Array.from({ length: count }, (_, i) => {
			const row = document.createElement('tr');
			const cells = [`{${i + 1}} ${names[i] ?? ''}`, first[i] ?? '', second[i] ?? ''];
			cells.forEach((text) => {
				row.insertCell().textContent = text;
			});
			return row;
		}));
		byId('example').textContent = byId('format').value.replace(/\{(\d+)\}/g, (_, n) => (first[n - 1] ?? '').trim());
	}

	async function post(step, params = {}, body = null) {
		const target = new URL(url + step);
		Object.entries(params).forEach(([key, value]) => target.searchParams.set(key, value));

		const response = await fetch(target, {
			method: 'POST',
			headers: { 'X-WP-Nonce': nonce, 'Content-Type': 'application/octet-stream' },
			body,
		});
		const result = await response.json().catch(() => ({}));
		if (!response.ok) {
			throw new Error(result.message || sprintf(
				/* translators: %d: HTTP status code. */
				__('The server answered %d.', 'osoitehaku'),
				response.status,
			));
		}
		return result;
	}

	/** Resending is safe, because the server skips addresses it already has. */
	async function postChunk(params, body) {
		for (let attempt = 1; ; attempt++) {
			try {
				return await post('chunk', params, body);
			} catch (error) {
				if (attempt === 4) {
					throw error;
				}
				await new Promise((resolve) => setTimeout(resolve, attempt * 2000));
			}
		}
	}

	async function runImport() {
		const params = { delimiter, format: byId('format').value };
		const firstChunk = await readLines(0);
		const hasBom = firstChunk[0] === 0xef && firstChunk[1] === 0xbb && firstChunk[2] === 0xbf;
		let position = hasBom ? 3 : 0;
		if (byId('header').checked) {
			position = firstChunk.indexOf(NEWLINE) + 1 || file.size;
		}

		await post('start');
		while (position < file.size) {
			const bytes = await readLines(position);
			await postChunk(params, bytes);
			position += bytes.length;
			byId('progress').value = position / file.size;
			byId('message').textContent = sprintf(
				/* translators: %d: percentage done. */
				__('%d%% done. Keep this page open.', 'osoitehaku'),
				Math.floor((position / file.size) * 100),
			);
		}
		return post('finish');
	}

	byId('file').addEventListener('change', async (event) => {
		byId('options').hidden = true;
		byId('message').textContent = '';
		[file] = event.target.files;
		if (!file) {
			return;
		}
		try {
			const lines = decode(await readLines(0)).split(/\r?\n/).filter((line) => line.trim());
			if (!lines.length) {
				throw new Error(__('The file is empty.', 'osoitehaku'));
			}
			delimiter = [';', '\t', '|', ','].reduce((best, char) => (
				lines[0].split(char).length > lines[0].split(best).length ? char : best
			), ',');
			rows = lines.slice(0, 3).map(parseLine);
			showPreview();
			byId('options').hidden = false;
		} catch (error) {
			byId('message').textContent = error.message;
		}
	});

	byId('header').addEventListener('change', showPreview);
	byId('format').addEventListener('input', showPreview);

	byId('import').addEventListener('submit', async (event) => {
		event.preventDefault();
		if (!/\{\d+\}/.test(byId('format').value)) {
			byId('message').textContent = __('The address needs at least one column, such as {1}.', 'osoitehaku');
			return;
		}
		const controls = event.target.querySelectorAll('input, button');
		controls.forEach((control) => { control.disabled = true; });
		byId('progress').hidden = false;
		byId('progress').value = 0;
		running = true;
		try {
			const { count } = await runImport();
			byId('count').textContent = count.toLocaleString();
			byId('message').textContent = sprintf(
				/* translators: %s: number of addresses. */
				__('Done. Addresses in the search: %s', 'osoitehaku'),
				count.toLocaleString(),
			);
		} catch (error) {
			byId('message').textContent = sprintf(
				/* translators: %s: error message. */
				__('The import stopped. The old addresses are still in use. %s', 'osoitehaku'),
				error.message,
			);
		}
		running = false;
		byId('progress').hidden = true;
		controls.forEach((control) => { control.disabled = false; });
	});

	window.addEventListener('beforeunload', (event) => {
		if (running) {
			event.preventDefault();
		}
	});
})();
