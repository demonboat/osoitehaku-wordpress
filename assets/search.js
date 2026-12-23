document.querySelectorAll('.osoitehaku').forEach((root) => {
	const input = root.querySelector('input');
	const list = root.querySelector('ul');
	const status = root.querySelector('.osoitehaku-status');
	const dialog = root.querySelector('dialog');
	const minLetters = Number(root.dataset.minLetters);

	let timer;
	let request;
	let selected = -1;

	function closeList() {
		list.hidden = true;
		list.replaceChildren();
		selected = -1;
		input.setAttribute('aria-expanded', 'false');
		input.removeAttribute('aria-activedescendant');
	}

	/** Forget the pending search, so a late answer cannot reopen the list. */
	function cancelSearch() {
		clearTimeout(timer);
		request?.abort();
	}

	function showSuggestions(addresses) {
		closeList();
		status.textContent = addresses.length ? '' : root.dataset.notFound;
		if (!addresses.length) {
			return;
		}
		list.append(...addresses.map((address, index) => {
			const item = document.createElement('li');
			item.id = `${list.id}-${index}`;
			item.setAttribute('role', 'option');
			item.setAttribute('aria-selected', 'false');
			item.textContent = address;
			return item;
		}));
		list.hidden = false;
		input.setAttribute('aria-expanded', 'true');
	}

	function select(index) {
		const items = [...list.children];
		selected = (index + items.length) % items.length;
		items.forEach((item, i) => item.setAttribute('aria-selected', String(i === selected)));
		items[selected].scrollIntoView({ block: 'nearest' });
		input.setAttribute('aria-activedescendant', items[selected].id);
	}

	function choose(address) {
		cancelSearch();
		closeList();
		input.value = address;
		dialog.querySelector('strong').textContent = address;
		dialog.showModal();
	}

	async function search(text) {
		request = new AbortController();
		const { signal } = request;
		const url = new URL(root.dataset.url);
		url.searchParams.set('q', text);

		try {
			const response = await fetch(url, { signal });
			if (!response.ok) {
				throw new Error(response.statusText);
			}
			showSuggestions(await response.json());
		} catch (error) {
			if (!signal.aborted) {
				closeList();
				status.textContent = root.dataset.error;
			}
		}
	}

	input.addEventListener('input', () => {
		const text = input.value.trim();
		cancelSearch();
		if ([...text].length < minLetters) {
			closeList();
			status.textContent = '';
			return;
		}
		timer = setTimeout(() => search(text), 150);
	});

	input.addEventListener('keydown', (event) => {
		if (list.hidden) {
			return;
		}
		if (event.key === 'ArrowDown') {
			event.preventDefault();
			select(selected + 1);
		} else if (event.key === 'ArrowUp') {
			event.preventDefault();
			select(selected < 0 ? -1 : selected - 1);
		} else if (event.key === 'Enter' && selected >= 0) {
			event.preventDefault();
			choose(list.children[selected].textContent);
		} else if (event.key === 'Escape') {
			closeList();
		}
	});

	// Keep the focus in the field, otherwise blur closes the list before the click.
	list.addEventListener('mousedown', (event) => event.preventDefault());
	list.addEventListener('click', (event) => {
		const item = event.target.closest('li');
		if (item) {
			choose(item.textContent);
		}
	});
	input.addEventListener('blur', () => {
		cancelSearch();
		closeList();
	});

	dialog.querySelector('button').addEventListener('click', () => dialog.close());
	dialog.addEventListener('click', (event) => {
		const box = dialog.getBoundingClientRect();
		const inside = event.clientX >= box.left && event.clientX <= box.right
			&& event.clientY >= box.top && event.clientY <= box.bottom;
		if (event.target === dialog && !inside) {
			dialog.close();
		}
	});
});
