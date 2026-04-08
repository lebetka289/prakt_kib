function normalize(text) {
    return String(text || '')
        .toLowerCase()
        .replace(/ё/g, 'е')
        .replace(/[^a-zа-я0-9\s-]/gi, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

const synonyms = new Map([
    ['оплата', ['платеж', 'месяц', 'стоимость']],
    ['расписание', ['урок', 'занятие', 'календарь']],
    ['оценка', ['успеваемость', 'прогресс', 'балл']],
    ['родитель', ['мама', 'папа', 'семья']],
    ['группа', ['класс', 'команда', 'поток']],
]);

function expandTerms(tokens) {
    const expanded = new Set(tokens);
    tokens.forEach((token) => {
        if (synonyms.has(token)) {
            synonyms.get(token).forEach((value) => expanded.add(value));
        }
    });
    return Array.from(expanded);
}

function getSearchableElements(scopeRoot) {
    const explicit = Array.from(document.querySelectorAll('[data-smart-search-item]'));
    if (explicit.length > 0) {
        return explicit;
    }
    return Array.from(
        scopeRoot.querySelectorAll('h1, h2, h3, h4, p, li, article, section, .kiber-card')
    );
}

function scoreText(text, queryTokens) {
    if (!text) {
        return 0;
    }
    let score = 0;
    queryTokens.forEach((token) => {
        if (text.includes(token)) {
            score += token.length > 4 ? 3 : 2;
        } else if (token.length > 3 && text.split(' ').some((word) => word.startsWith(token.slice(0, 3)))) {
            score += 1;
        }
    });
    return score;
}

function mountSmartSearch() {
    const scopes = document.querySelectorAll('[data-kiber-smart-search-scope]');
    if (!scopes.length) {
        return;
    }

    const corpus = getSearchableElements(document.body)
        .map((el) => ({
            element: el,
            text: normalize(el.getAttribute('data-smart-search-text') ?? el.textContent ?? ''),
        }))
        .filter((item) => item.text.length > 0);

    scopes.forEach((scope) => {
        const input = scope.querySelector('[data-kiber-smart-search-input]');
        const results = scope.querySelector('[data-kiber-smart-search-results]');
        if (!input || !results) {
            return;
        }

        const render = (rows) => {
            if (!rows.length) {
                results.innerHTML = '<p class="p-3 text-xs text-slate-500">Ничего не найдено.</p>';
                results.classList.remove('hidden');
                return;
            }

            results.innerHTML = rows
                .map((row, index) => {
                    const label = row.text.slice(0, 120);
                    return `<button type="button" class="kiber-smart-search-item" data-kiber-smart-result="${index}">${label}</button>`;
                })
                .join('');
            results.classList.remove('hidden');

            results.querySelectorAll('[data-kiber-smart-result]').forEach((button) => {
                button.addEventListener('click', () => {
                    const picked = rows[Number(button.getAttribute('data-kiber-smart-result'))];
                    if (!picked) {
                        return;
                    }
                    picked.element.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    picked.element.classList.add('ring-2', 'ring-teal-300');
                    window.setTimeout(() => picked.element.classList.remove('ring-2', 'ring-teal-300'), 1200);
                    results.classList.add('hidden');
                });
            });
        };

        input.addEventListener('input', () => {
            const q = normalize(input.value);
            if (q.length < 2) {
                results.classList.add('hidden');
                return;
            }
            const tokens = expandTerms(q.split(' ').filter(Boolean));
            const top = corpus
                .map((item) => ({ ...item, score: scoreText(item.text, tokens) }))
                .filter((item) => item.score > 0)
                .sort((a, b) => b.score - a.score)
                .slice(0, 8);
            render(top);
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                results.classList.add('hidden');
                input.blur();
            }
        });

        document.addEventListener('click', (event) => {
            if (!scope.contains(event.target)) {
                results.classList.add('hidden');
            }
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', mountSmartSearch);
} else {
    mountSmartSearch();
}
