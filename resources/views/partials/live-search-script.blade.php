<script>
    (function () {
        if (window.__oemsLiveFilterBound) {
            return;
        }
        window.__oemsLiveFilterBound = true;

        function fold(value) {
            return String(value || '')
                .toLowerCase()
                .normalize('NFKD')
                .replace(/[\u0300-\u036f]/g, '')
                .replace(/[^a-z0-9@.\s]/g, ' ')
                .replace(/\s+/g, ' ')
                .trim();
        }

        function subsequenceScore(needle, haystack) {
            if (!needle || !haystack || needle.length > haystack.length) {
                return 0;
            }
            let i = 0;
            let consecutive = 0;
            let maxConsecutive = 0;
            let last = -2;
            for (let j = 0; j < haystack.length && i < needle.length; j += 1) {
                if (haystack[j] === needle[i]) {
                    consecutive = (j === last + 1) ? consecutive + 1 : 1;
                    maxConsecutive = Math.max(maxConsecutive, consecutive);
                    last = j;
                    i += 1;
                }
            }
            if (i < needle.length) {
                return 0;
            }
            return 0.45 + (0.55 * (maxConsecutive / needle.length));
        }

        function tokenScore(token, haystack) {
            if (!token || !haystack) {
                return 0;
            }
            if (haystack === token) {
                return 100;
            }
            if (haystack.startsWith(token)) {
                return 90;
            }
            const words = haystack.split(' ');
            for (let w = 0; w < words.length; w += 1) {
                const word = words[w];
                if (word === token) {
                    return 80;
                }
                if (word.startsWith(token)) {
                    return 70;
                }
                if (word.includes(token)) {
                    return 45;
                }
            }
            if (haystack.includes(token)) {
                return 35;
            }
            const fuzzy = subsequenceScore(token, haystack);
            return fuzzy >= 0.45 ? Math.round(22 * fuzzy) : 0;
        }

        function rank(query, haystack) {
            const q = fold(query);
            if (!q) {
                return 1;
            }
            const hay = fold(haystack);
            if (!hay) {
                return 0;
            }
            const tokens = q.split(' ');
            let total = 0;
            for (let i = 0; i < tokens.length; i += 1) {
                const score = tokenScore(tokens[i], hay);
                if (score <= 0) {
                    return 0;
                }
                total += score;
            }
            return total;
        }

        function applyLocalFilter(root, query, hidePager) {
            const rows = root.querySelectorAll('[data-live-row]');
            if (!rows.length) {
                return;
            }
            let visible = 0;
            rows.forEach(function (row) {
                const match = rank(query, row.getAttribute('data-search') || row.textContent) > 0;
                row.hidden = !match;
                if (match) {
                    visible += 1;
                }
            });
            const empty = root.querySelector('[data-live-empty]');
            if (empty) {
                empty.hidden = visible !== 0;
            }
            const pager = root.querySelector('[data-live-pager]');
            if (pager && hidePager) {
                pager.style.display = (query && query.trim()) ? 'none' : '';
            }
        }

        function bindLiveFilterForm(form) {
            const root = form.closest('[data-live-filter-root]') || document;
            const input = form.querySelector('[data-live-filter-input]');
            const results = root.querySelector('[data-live-filter-results]');
            let timer = null;
            let request = null;
            let seq = 0;

            const setBusy = function (busy) {
                if (!results) {
                    return;
                }
                results.style.opacity = busy ? '0.55' : '';
                results.style.pointerEvents = busy ? 'none' : '';
            };

            const localFilter = function () {
                if (!results) {
                    return;
                }
                applyLocalFilter(results, input ? input.value : '', true);
            };

            const fetchResults = function () {
                if (!results) {
                    return;
                }
                const params = new URLSearchParams(new FormData(form));
                params.delete('page');
                const url = (form.getAttribute('action') || window.location.pathname) + '?' + params.toString();
                const id = ++seq;
                if (request) {
                    request.abort();
                }
                request = new AbortController();
                setBusy(true);
                fetch(url, {
                    method: 'GET',
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html',
                    },
                    signal: request.signal,
                }).then(function (response) {
                    return response.text();
                }).then(function (html) {
                    if (id !== seq) {
                        return;
                    }
                    const parsed = new DOMParser().parseFromString(html, 'text/html');
                    const next = parsed.querySelector('[data-live-filter-results]');
                    if (!next) {
                        return;
                    }
                    results.innerHTML = next.innerHTML;
                    history.replaceState(null, '', url);
                    applyLocalFilter(results, input ? input.value : '', false);
                    const pager = results.querySelector('[data-live-pager]');
                    if (pager) {
                        pager.style.display = '';
                    }
                }).catch(function (error) {
                    if (error && error.name === 'AbortError') {
                        return;
                    }
                }).finally(function () {
                    if (id === seq) {
                        setBusy(false);
                        request = null;
                    }
                });
            };

            const scheduleFetch = function (immediate) {
                clearTimeout(timer);
                if (immediate) {
                    fetchResults();
                    return;
                }
                timer = setTimeout(fetchResults, 420);
            };

            form.addEventListener('submit', function (event) {
                event.preventDefault();
                localFilter();
                scheduleFetch(true);
            });

            if (input) {
                input.setAttribute('autocomplete', 'off');
                input.addEventListener('input', function () {
                    localFilter();
                    scheduleFetch(false);
                });
                input.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        scheduleFetch(true);
                    }
                });
            }

            form.querySelectorAll('[data-live-filter-change]').forEach(function (el) {
                el.addEventListener('change', function () {
                    scheduleFetch(true);
                });
            });
        }

        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('form.live-filter-form').forEach(bindLiveFilterForm);
        });
    })();
</script>
