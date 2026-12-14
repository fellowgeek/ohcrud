(() => {
    const find = selector => document.querySelector(selector);
    const all = selector => [...document.querySelectorAll(selector)];
    const base = document.body.dataset.base;
    const mobile = matchMedia('(max-width: 50rem)');
    const chapters = find('.chapters');
    const menu = find('.compact-nav');
    const dialog = find('.search-box');
    const query = find('#query');
    const results = find('#results');
    const status = find('.result-status');
    const trigger = find('.search-trigger');
    const notice = find('#notice');

    document.documentElement.classList.add('interactive');

    // Keep native disclosure behavior on mobile and an open rail on larger screens.
    function setNavigation() {
        menu.open = false;
        if (chapters !== null) {
            chapters.open = mobile.matches === false;
            if (chapters.open === true) {
                const active = find('.chapters [aria-current]');
                if (active.offsetTop + active.offsetHeight > chapters.clientHeight) {
                    chapters.scrollTop = active.offsetTop - chapters.clientHeight / 2;
                }
            }
        }
    }

    function closeMenus() {
        menu.open = false;
        if (chapters !== null && mobile.matches === true) {
            chapters.open = false;
        }
    }

    setNavigation();
    mobile.addEventListener('change', setNavigation);
    document.addEventListener('click', event => {
        if (menu.contains(event.target) === false || event.target.closest('a') !== null) {
            menu.open = false;
        }
        if (chapters !== null && mobile.matches === true && chapters.contains(event.target) === false) {
            chapters.open = false;
        }
        if (event.target.closest('.compact-sections a') !== null) {
            find('.compact-sections').open = false;
        }
    });

    // The section nearest the top becomes the current link, even for short final sections.
    if (chapters !== null) {
        const anchors = all('.outline nav a');
        const headings = anchors.map(link => document.getElementById(link.hash.slice(1)));
        let current = -1;

        function setCurrentSection() {
            const atEnd = window.scrollY + window.innerHeight >= document.documentElement.scrollHeight - 4;
            const next = atEnd ? headings.length - 1 : headings.findLastIndex(el => el.getBoundingClientRect().top < 140);
            if (next !== current) {
                anchors[current]?.removeAttribute('aria-current');
                current = next;
                anchors[next]?.setAttribute('aria-current', 'location');
            }
        }

        setCurrentSection();
        window.addEventListener('scroll', setCurrentSection, {passive: true});
        window.addEventListener('resize', setCurrentSection);
    }

    // The screenshots are genuine examples. Switching views never changes application data.
    const views = all('.tour-controls button');
    function selectView(selected) {
        for (const view of views) {
            const panel = document.getElementById(view.getAttribute('aria-controls'));
            view.setAttribute('aria-pressed', String(view === selected));
            panel.hidden = view !== selected;
        }
    }
    for (const view of views) {
        view.addEventListener('click', () => selectView(view));
    }
    selectView(views[0]);

    // Show copy feedback in the control as well as a screen-reader status message.
    let noticeTimeout;
    function announce(message, state) {
        clearTimeout(noticeTimeout);
        notice.dataset.state = state;
        notice.textContent = message;
        noticeTimeout = setTimeout(() => {
            notice.textContent = '';
        }, 3200);
    }

    for (const button of all('[data-copy]')) {
        const label = button.querySelector('span');
        const original = label.textContent;
        let reset;
        button.addEventListener('click', async () => {
            clearTimeout(reset);
            button.disabled = true;
            const page = button.dataset.copy === 'page';
            try {
                let text;
                if (page === true) {
                    const response = await fetch(button.dataset.file);
                    if (response.ok === false) {
                        throw new Error('Markdown unavailable');
                    }
                    text = await response.text();
                } else {
                    text = button.closest('.example').querySelector('code').textContent;
                }
                await navigator.clipboard.writeText(text);
                label.textContent = 'Copied';
                announce(page === true ? 'Page copied as Markdown.' : 'Code copied.', 'success');
            } catch {
                announce(page === true ? 'Copy unavailable. Download the Markdown file instead.' : 'Copy unavailable. Select the code and copy it manually.', 'error');
            } finally {
                button.disabled = false;
                reset = setTimeout(() => {
                    label.textContent = original;
                }, 2000);
            }
        });
    }

    // Search headings, API identifiers, prose and code locally. Rank exact names first.
    const suggested = ['installation', 'publish', 'quickstart', 'components', 'agents'];
    const entries = (window.ohcrudIndex ?? []).map(entry => ({
        ...entry,
        title: (entry.page + ' ' + entry.section).toLowerCase(),
        body: entry.text.toLowerCase()
    }));

    function matchesFor(input) {
        if (input === '') {
            return suggested.map(slug => entries.find(entry => entry.href === slug + '.html'))
                .filter(entry => entry !== undefined);
        }
        const terms = input.split(/\s+/);
        const matches = [];
        for (const entry of entries) {
            const match = terms.every(term => entry.title.includes(term) || entry.body.includes(term));
            if (match === false) {
                continue;
            }
            let score = entry.section === '' ? 3 : 0;
            // Prefer a route's reference over articles that only use it in an example.
            if (entry.href.startsWith('api.html#') === true && entry.body.includes('/' + input.replace(/^\//, ''))) {
                score += 25;
            }
            if (entry.page.toLowerCase() === input || entry.section.toLowerCase() === input) {
                score += 100;
            }
            if (entry.title.includes(input)) {
                score += 30;
            }
            if (entry.body.includes(input)) {
                score += 10;
            }
            for (const term of terms) {
                if (entry.title.includes(term)) {
                    score += 8;
                }
            }
            matches.push({score, entry});
        }
        return matches.sort((a, b) => b.score - a.score).map(match => match.entry);
    }

    function showResults() {
        const input = query.value.trim().toLowerCase();
        const matches = matchesFor(input);
        results.replaceChildren();
        status.classList.toggle('empty', matches.length === 0);
        status.textContent = input === '' ? 'Suggested guides' : `${matches.length} matching section${matches.length === 1 ? '' : 's'}`;
        if (matches.length === 0) {
            status.textContent = entries.length === 0 ? 'Search could not load. Reload this page to try again.' :
                'No matches. Try a shorter term such as “routing” or “passkeys”.';
        }
        for (const item of matches) {
            const row = document.createElement('li');
            const link = document.createElement('a');
            link.href = base + 'docs/' + item.href;
            link.dataset.topic = item.topic;
            link.textContent = item.section === '' ? item.page : item.page + ' / ' + item.section;
            const snippet = document.createElement('p');
            const offset = item.body.indexOf(input.split(/\s+/)[0]);
            const start = offset > 85 ? item.body.lastIndexOf(' ', offset - 35) + 1 : 0;
            const end = start + 135;
            snippet.textContent = (start > 0 ? '…' : '') + item.text.slice(start, end) + (end < item.text.length ? '…' : '');
            link.append(snippet);
            row.append(link);
            results.append(row);
        }
        results.scrollTop = 0;
    }

    function openSearch() {
        closeMenus();
        query.value = '';
        showResults();
        dialog.showModal();
        query.focus();
    }

    if (/Mac|iPhone|iPad/.test(navigator.platform) === true) {
        trigger.querySelector('kbd').textContent = '⌘ K';
    }
    trigger.addEventListener('click', openSearch);
    query.addEventListener('input', showResults);
    find('.close-search').addEventListener('click', () => dialog.close());
    results.addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
        if (event.target === dialog) {
            dialog.close();
        }
    });
    document.addEventListener('keydown', event => {
        const key = event.key;
        const shortcut = (event.metaKey === true || event.ctrlKey === true) && key.toLowerCase() === 'k';
        if (shortcut === true || (key === '/' && dialog.open === false)) {
            event.preventDefault();
            openSearch();
        } else if (dialog.open === true && key === 'Escape') {
            // Close in one keystroke even when the search input has a value.
            event.preventDefault();
            dialog.close();
        } else if (dialog.open === true) {
            const links = all('#results a');
            const index = links.indexOf(document.activeElement);
            if (key === 'Enter' && document.activeElement === query) {
                event.preventDefault();
                links[0]?.click();
            } else if (links.length > 0 && (key === 'ArrowDown' || key === 'ArrowUp')) {
                event.preventDefault();
                if (index === 0 && key === 'ArrowUp') {
                    query.focus();
                } else if (index === -1 && key === 'ArrowUp') {
                    links.at(-1).focus();
                } else {
                    links[(index + (key === 'ArrowDown' ? 1 : -1)) % links.length].focus();
                }
            }
        } else if (key === 'Escape') {
            if (menu.open === true) {
                menu.querySelector('summary').focus();
            } else if (mobile.matches === true && chapters?.open === true) {
                chapters.querySelector('summary').focus();
            }
            closeMenus();
        }
    });
})();
