/*
 * Search field for an association, a progressive enhancement of its <select>, which keeps the value.
 *
 * The element <autogrid-association-search> contains the select and the markup of the theme. All state that must
 * survive a page restored by Turbo or by the browser is in the select, so a new element only reads it again.
 */
(() => {
    const NAME = 'autogrid-association-search';
    const DELAY = 200;

    if (customElements.get(NAME)) {
        return;
    }

    customElements.define(NAME, class extends HTMLElement {
        connectedCallback() {
            this.select = this.querySelector('select');
            this.input = this.part('input');
            this.listeners = new AbortController();
            this.timer = null;
            this.request = null;
            this.active = null;
            this.isTyped = false;

            const on = (target, types, listener, capture = false) => types.split(' ').forEach(
                (type) => target.addEventListener(type, listener, {signal: this.listeners.signal, capture})
            );
            on(this.input, 'input', () => {
                this.isTyped = true;
                this.open(DELAY);
            });
            on(this.input, 'click', () => {
                if (!this.isOpen) {
                    this.input.select();
                    this.open();
                }
            });
            on(this.input, 'blur', () => this.close());
            // Before the listeners of the page, which would close a dialog around the field on Escape.
            on(window, 'keydown', (event) => event.target === this.input && this.press(event), true);
            // The input keeps the focus while the mouse uses the list.
            on(this.part('popup'), 'mousedown', (event) => event.preventDefault());
            on(this.part('results'), 'click', (event) => this.choose(event.target.closest('[role=option]')));
            on(this.part('clear'), 'click', () => this.setSelected([], true));
            on(this.part('selected'), 'click', (event) => {
                const value = event.target.closest('[data-part=remove]')?.dataset.value;
                if (value !== undefined) {
                    this.setSelected(this.selected.filter((option) => option.value !== value), true);
                }
            });
            // The browser may restore the select after the page is loaded.
            on(window, 'pageshow', () => this.show());

            for (const label of this.select.labels) {
                label.htmlFor = this.input.id;
            }
            this.select.hidden = true;
            this.select.required = false;
            this.part('control').hidden = false;
            this.input.disabled = this.part('clear').disabled = this.select.disabled;
            this.close();
        }

        disconnectedCallback() {
            this.listeners.abort();
            this.stop();
        }

        part(name, parent = this) {
            return parent.querySelector(`[data-part=${name}]`);
        }

        get isOpen() {
            return !this.part('popup').hidden;
        }

        get selected() {
            return [...this.select.selectedOptions].filter((option) => option.value !== '');
        }

        /** Shows the value of the select. */
        show() {
            const selected = this.selected;
            if (this.select.multiple) {
                this.input.value = '';
                this.fill(this.part('selected'), selected, (item, option) => {
                    const button = this.part('remove', item);
                    button.dataset.value = option.value;
                    button.disabled = this.select.disabled;
                    button.setAttribute('aria-label', `${button.getAttribute('aria-label')} ${option.text}`);
                });
            } else {
                this.input.value = selected[0]?.text ?? '';
            }
            this.input.required = this.hasAttribute('required') && selected.length === 0;
            this.part('clear').hidden = this.select.multiple || selected.length === 0;
            this.isTyped = false;
        }

        setSelected(options, focus = false) {
            this.select.replaceChildren(
                ...[...this.select.options].filter((option) => option.value === ''),
                ...options.map((option) => new Option(option.text, option.value, true, true))
            );
            if (options.length === 0) {
                this.select.value = '';
            }
            this.select.dispatchEvent(new Event('change', {bubbles: true}));
            this.show();
            if (focus) {
                this.input.focus();
            }
        }

        press(event) {
            if (event.isComposing) {
                return;
            }
            const options = [...this.part('results').querySelectorAll('[role=option]')];
            const index = options.indexOf(this.active);
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                if (!this.isOpen) {
                    this.open();
                } else if (options.length > 0) {
                    const start = index < 0 && event.key === 'ArrowUp' ? 0 : index;
                    const step = event.key === 'ArrowDown' ? 1 : -1;
                    this.activate(options[(start + step + options.length) % options.length]);
                }
            } else if (event.key === 'Enter' && this.isOpen) {
                this.choose(this.active);
            } else if (event.key === 'Escape' && this.isOpen) {
                this.isTyped = false;
                this.close();
                event.stopPropagation();
            } else {
                return;
            }
            event.preventDefault();
        }

        activate(option) {
            this.active?.classList.remove(...this.dataset.activeClass.split(' '));
            this.active = option;
            option?.classList.add(...this.dataset.activeClass.split(' '));
            option?.scrollIntoView({block: 'nearest'});
            this.input.setAttribute('aria-activedescendant', option?.id ?? '');
        }

        choose(option) {
            if (!option) {
                return;
            }
            const choice = {value: option.dataset.value, text: this.part('label', option).textContent};
            if (!this.select.multiple) {
                this.setSelected([choice]);
                this.close();

                return;
            }
            // The list stays open for further choices.
            const {value: term} = this.input;
            const others = this.selected.filter((item) => item.value !== choice.value);
            this.setSelected(others.length < this.selected.length ? others : [...others, choice]);
            this.input.value = term;
            this.markSelected(option);
        }

        markSelected(option) {
            const isSelected = this.selected.some((item) => item.value === option.dataset.value);
            option.setAttribute('aria-selected', String(isSelected));
            this.part('check', option).hidden = !isSelected;
        }

        open(delay = 0) {
            this.part('popup').hidden = false;
            this.input.setAttribute('aria-expanded', 'true');
            this.activate(null);
            this.report('loading');
            this.stop();
            this.timer = setTimeout(() => this.load(), delay);
        }

        close() {
            this.stop();
            if (this.isTyped && !this.select.multiple && this.input.value.trim() === '' && this.selected.length > 0) {
                this.setSelected([]);
            }
            this.part('popup').hidden = true;
            this.input.setAttribute('aria-expanded', 'false');
            this.activate(null);
            this.fill(this.part('results'), []);
            this.show();
        }

        stop() {
            clearTimeout(this.timer);
            this.request?.abort();
        }

        async load() {
            const request = this.request = new AbortController();
            const url = new URL(this.select.dataset.url, document.baseURI);
            url.searchParams.set('agForm', this.select.dataset.form);
            url.searchParams.set('agField', this.select.dataset.field);
            // The label of the present value is no term.
            url.searchParams.set('agTerm', this.isTyped ? this.input.value : '');
            let answer = null;
            try {
                // An error of the grid is an HTML page.
                const response = await fetch(url, {signal: request.signal, headers: {Accept: 'application/json'}});
                answer = await response.json();
            } catch {
                if (request.signal.aborted) {
                    return;
                }
            }

            const results = answer?.results ?? [];
            this.fill(this.part('results'), results, (item, {value}, index) => {
                item.id = `${this.input.id}_${index}`;
                item.dataset.value = value;
                this.markSelected(item);
            });
            this.activate(this.isTyped ? this.part('results').querySelector('[role=option]') : null);
            this.part('results').scrollTop = 0;
            this.report(answer === null ? 'error' : results.length === 0 ? 'empty' : answer.hasMore ? 'more' : null);
            const reveal = () => this.part('popup').scrollIntoView({block: 'nearest', behavior: 'instant'});
            reveal();
            // A dropdown around the field can change its side after the page scrolls, which moves the list.
            requestAnimationFrame(reveal);
        }

        /** Shows one message or none. */
        report(name) {
            for (const message of ['loading', 'empty', 'more', 'error']) {
                this.part(message).hidden = message !== name;
            }
        }

        /** Replaces the items of a list by copies of its template. */
        fill(list, items, prepare = () => {}) {
            const template = list.querySelector('template');
            list.replaceChildren(template, ...items.map((item, index) => {
                const element = template.content.firstElementChild.cloneNode(true);
                this.part('label', element).textContent = item.label ?? item.text;
                prepare(element, item, index);

                return element;
            }));
        }
    });
})();
