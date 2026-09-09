/*!
	LiteCart v3.0.0 - Superfast, lightweight e-commerce platform built built with for simplicity.
	Link: https://www.litecart.net/
	License: CC-BY-ND-4.0
	Author: T. Almroth, LiteCart AB
*/

/* Native equivalents for jQuery's loadStylesheet / loadScript helpers.
 * The originals lived on $ inside waitFor('jQuery', ...). Expose them
 * on window.frameworkLoad so PHP-injected scripts can still use them.
 */
(function() {

	window.frameworkLoad = window.frameworkLoad || {};

	// Stylesheet Loader
	window.frameworkLoad.loadStylesheet = function(url, options, callback, fallback) {

		options = Object.assign(options || {}, {
			rel: 'stylesheet',
			href: url,
			cache: true,
			onload: callback,
			onerror: fallback
		});

		const link = document.createElement('link');
		for (const k in options) {
			if (Object.prototype.hasOwnProperty.call(options, k)) {
				link.setAttribute(k === 'onload' || k === 'onerror' ? 'data-' + k : k, options[k]);
			}
		}
		if (options.onload)  link.addEventListener('load',  options.onload);
		if (options.onerror) link.addEventListener('error', options.onerror);
		document.head.appendChild(link);
	};

	// JavaScript Loader
	window.frameworkLoad.loadScript = function(url, options, callback, fallback) {

		options = Object.assign(options || {}, {
			method: 'GET',
			cache: true
		});

		return fetch(url, { method: options.method, cache: options.cache ? 'default' : 'no-store' })
			.then(r => r.ok ? r.text() : Promise.reject(new Error(r.statusText)))
			.then(src => {
				const script = document.createElement('script');
				script.text = src;
				document.head.appendChild(script);
				if (callback) callback();
			})
			.catch(err => {
				if (fallback) fallback(err);
				throw err;
			});
	};

})();


/*
	Simplified Carousel with Swipe Support — vanilla JS port.
	Behavior mirrors the previous jQuery Carousel: keyboard, autoplay,
	hover-pause, swipe, indicator navigation, and a data-API for
	[data-slide]/[data-slide-to] controls.
*/

(function() {
	'use strict';

	const DEFAULTS = {
		interval: 5000,
		pause: 'hover',
		wrap: true,
		keyboard: true,
		touch: true
	};

	class Carousel {
		constructor(element, options) {
			this.element = element;
			this.indicatorsContainer = element.querySelector('.carousel-indicators');
			this.options = Object.assign({}, DEFAULTS, options || {});
			this.paused = false;
			this.sliding = false;
			this.interval = null;
			this.touchStartX = 0;
			this.init();
		}

		get items() { return Array.from(this.element.querySelectorAll('.item')); }
		get activeItem() { return this.element.querySelector('.item.active'); }

		init() {
			this.setupEvents();
			if (this.options.interval) this.cycle();
		}

		setupEvents() {
			if (this.options.keyboard) {
				this.element.addEventListener('keydown', e => {
					if (/input|textarea/i.test(e.target.tagName)) return;
					if (e.which === 37) { e.preventDefault(); this.prev(); }
					if (e.which === 39) { e.preventDefault(); this.next(); }
				});
			}

			if (this.options.pause === 'hover') {
				this.element.addEventListener('mouseenter', () => this.pause());
				this.element.addEventListener('mouseleave', () => this.cycle());
			}

			if (this.options.touch) {
				this.element.addEventListener('touchstart', e => {
					if (e.touches.length === 1) {
						this.touchStartX = e.touches[0].clientX;
					}
				}, { passive: true });

				this.element.addEventListener('touchend', e => {
					if (e.changedTouches.length === 1) {
						const deltaX = e.changedTouches[0].clientX - this.touchStartX;
						if (Math.abs(deltaX) > 50) {
							if (deltaX > 0) this.prev(); else this.next();
						}
					}
				}, { passive: true });
			}
		}

		cycle() {
			this.paused = false;
			if (this.interval) clearInterval(this.interval);
			if (this.options.interval) {
				this.interval = setInterval(() => this.next(), this.options.interval);
			}
			return this;
		}

		pause() {
			this.paused = true;
			if (this.interval) {
				clearInterval(this.interval);
				this.interval = null;
			}
			return this;
		}

		next() {
			if (this.sliding) return this;
			return this.slide('next');
		}

		prev() {
			if (this.sliding) return this;
			return this.slide('prev');
		}

		to(index) {
			const items = this.items;
			const activeIndex = items.indexOf(this.activeItem);
			if (index < 0 || index >= items.length || index === activeIndex) return this;
			if (this.sliding) {
				this.element.addEventListener('slid.carousel', () => { this.to(index); }, { once: true });
				return this;
			}
			const direction = index > activeIndex ? 'next' : 'prev';
			return this.slide(direction, items[index]);
		}

		slide(type, next) {
			const active = this.activeItem;
			const nextEl = next || this.getNext(type, active);
			const direction = type === 'next' ? 'left' : 'right';

			if (!nextEl || nextEl.classList.contains('active') || this.sliding) return this;

			// slide event
			if (this.element.dispatchEvent(new CustomEvent('slide.carousel', {
				detail: { relatedTarget: nextEl, direction },
				cancelable: true,
			})).defaultPrevented) return this;

			this.sliding = true;
			const wasCycling = this.interval;
			wasCycling && this.pause();

			// Indicators
			if (this.indicatorsContainer) {
				this.indicatorsContainer.querySelectorAll('.active').forEach(i => i.classList.remove('active'));
				const items = this.items;
				const nextIndex = items.indexOf(nextEl);
				const indicatorChildren = this.indicatorsContainer.children;
				if (indicatorChildren[nextIndex]) {
					indicatorChildren[nextIndex].classList.add('active');
				}
			}

			const fireSlid = () => {
				this.element.dispatchEvent(new CustomEvent('slid.carousel', { detail: { relatedTarget: nextEl, direction } }));
			};

			// CSS-transition based slide if the element has the .slide class.
			if (this.element.classList.contains('slide') && 'animate' in HTMLElement.prototype) {
				nextEl.classList.add(type);
				void nextEl.offsetWidth; // force reflow
				active.classList.add(direction);
				nextEl.classList.add(direction);

				const cleanup = () => {
					nextEl.classList.remove(type, direction);
					nextEl.classList.add('active');
					active.classList.remove('active', direction);
					this.sliding = false;
					fireSlid();
				};

				let transitioned = false;
				nextEl.addEventListener('transitionend', (e) => {
					if (e.target !== nextEl) return;
					if (transitioned) return;
					transitioned = true;
					cleanup();
				}, { once: true });
				// Safety fallback
				setTimeout(() => { if (!transitioned) { transitioned = true; cleanup(); } }, 700);

			} else {
				active.classList.remove('active');
				nextEl.classList.add('active');
				this.sliding = false;
				fireSlid();
			}

			wasCycling && this.cycle();
			return this;
		}

		getNext(direction, active) {
			const items = this.items;
			const activeIndex = items.indexOf(active);
			const isGoingToWrap = (direction === 'prev' && activeIndex === 0) ||
								  (direction === 'next' && activeIndex === items.length - 1);
			if (isGoingToWrap && !this.options.wrap) return active;
			const delta = direction === 'prev' ? -1 : 1;
			const itemIndex = (activeIndex + delta) % items.length;
			return items[itemIndex];
		}
	}

	function readData(el) {
		const data = {};
		for (const key in el.dataset) {
			data[key] = el.dataset[key];
		}
		return data;
	}

	function initCarousel(target, option) {
		let instance = target.__carousel;
		const options = Object.assign({}, DEFAULTS, readData(target), typeof option === 'object' && option ? option : {});
		if (!instance) {
			instance = new Carousel(target, options);
			target.__carousel = instance;
		}
		if (typeof option === 'number') {
			instance.to(option);
		} else if (typeof option === 'string') {
			if (typeof instance[option] === 'function') instance[option]();
		} else if (options.interval) {
			instance.pause().cycle();
		}
		return instance;
	}

	// Data API — delegated click handler for [data-slide] / [data-slide-to].
	document.addEventListener('click', function(e) {
		const trigger = e.target.closest('[data-slide]');
		if (!trigger) return;
		const targetSelector = trigger.getAttribute('data-target');
		const target = targetSelector ? document.querySelector(targetSelector) : trigger.closest('.carousel');
		if (!target || !target.classList.contains('carousel')) return;

		const options = Object.assign({}, readData(target), readData(trigger));
		const slideIndex = trigger.getAttribute('data-slide-to');
		if (slideIndex) options.interval = false;

		e.preventDefault();
		const instance = initCarousel(target, options);
		if (slideIndex) {
			instance.to(parseInt(slideIndex, 10));
		} else {
			// 'prev' / 'next' string dispatch
			if (options.slide === 'prev') instance.prev();
			else if (options.slide === 'next') instance.next();
		}
	});

	// Auto-init on data-ride="carousel" once the page is loaded.
	window.addEventListener('load', function() {
		document.querySelectorAll('[data-ride="carousel"]').forEach(el => initCarousel(el, readData(el)));
	});

	window.LitecoreCarousel = { init: initCarousel, Carousel: Carousel };

})();


// Draggable — drag-to-reorder inside [draggable="true"] containers.
(function() {

	// Inject the grabbable styles.
	const style = document.createElement('style');
	style.textContent = [
		'[draggable="true"] .grabbed { opacity: 0.5; }',
		'[draggable="true"] .grabbable { cursor: ns-resize; }',
	].join('\n');
	document.head.appendChild(style);

	function initDraggable(el) {
		if (el.dataset.draggableReady === '1') return;
		el.dataset.draggableReady = '1';
		el.style.position = 'relative';
		el.style.userSelect = 'none';
		el.addEventListener('dragstart', function(e) { e.preventDefault(); });
		el.addEventListener('selectstart', function(e) { e.preventDefault(); });
	}

	document.addEventListener('DOMContentLoaded', function() {
		document.querySelectorAll('[draggable="true"]').forEach(initDraggable);
	});

	let isDragging = false;
	let dragElement = null;

	document.addEventListener('mousedown', function(e) {
		if (!e.target.matches('[draggable="true"] .grabbable')) return;
		e.preventDefault();
		const handle = e.target;
		const element = handle.closest('[draggable="true"]');
		if (!element) return;
		initDraggable(element);

		isDragging = true;
		dragElement = element;
		element.classList.add('grabbed');
		if (element.parentElement) element.parentElement.classList.add('dragging');
	});

	document.addEventListener('mousemove', function(e) {
		if (!isDragging || !dragElement) return;
		e.preventDefault();
		const mouseY = e.pageY;
		const parent = dragElement.parentElement;
		if (!parent) return;
		const siblings = Array.from(parent.children).filter(c => c !== dragElement && !c.classList.contains('grabbed'));
		const dragIndex = Array.prototype.indexOf.call(parent.children, dragElement);
		siblings.forEach(sibling => {
			const rect = sibling.getBoundingClientRect();
			const siblingTop = rect.top + window.pageYOffset;
			const siblingBottom = siblingTop + rect.height;
			if (mouseY >= siblingTop && mouseY <= siblingBottom) {
				const siblingIndex = Array.prototype.indexOf.call(parent.children, sibling);
				if (dragIndex > siblingIndex) {
					parent.insertBefore(dragElement, sibling);
				} else if (dragIndex < siblingIndex) {
					parent.insertBefore(dragElement, sibling.nextSibling);
				}
			}
		});
	});

	document.addEventListener('mouseup', function() {
		if (!isDragging) return;
		isDragging = false;
		if (dragElement) {
			dragElement.classList.remove('grabbed');
			if (dragElement.parentElement) dragElement.parentElement.classList.remove('dragging');
			dragElement = null;
		}
	});

})();


// Native equivalent of jQuery's :input pseudo-class — form elements that
// can be checked, focused, or carry a value.
const FORM_INPUT_SELECTOR = 'input, select, textarea, button, output';

// Dropdown toggle
document.addEventListener('click', function(e) {

	// 1) Toggle open/closed on the dropdown toggle button.
	const toggle = e.target.closest('.dropdown [data-toggle="dropdown"]');
	if (toggle) {
		const dropdown = toggle.closest('.dropdown');
		if (dropdown) dropdown.classList.toggle('open');
		return;
	}

	// 2) Selection in a dropdown-item closes the menu.
	const item = e.target.closest('.dropdown-item a, .dropdown-item button, .dropdown-item input[type="radio"]');
	if (item) {
		const dropdown = item.closest('.dropdown');
		if (dropdown) dropdown.classList.remove('open');
		return;
	}

	// 3) Click outside any open dropdown closes it.
	const open = document.querySelectorAll('.dropdown.open');
	if (!open.length) return;
	if (e.target.closest('.dropdown')) return;
	open.forEach(d => d.classList.remove('open'));
});

// Keep the visible label in sync when the value changes.
document.addEventListener('change', function(e) {
	if (!e.target.closest('.dropdown ' + FORM_INPUT_SELECTOR)) return;
	const dropdown = e.target.closest('.dropdown');
	if (!dropdown) return;
	const toggle = dropdown.querySelector('.dropdown-toggle.form-select');
	if (!toggle) return;
	const values = [];
	dropdown.querySelectorAll(FORM_INPUT_SELECTOR + ':checked').forEach(inp => {
		const label = inp.parentElement ? inp.parentElement.textContent.trim() : '';
		values.push(label);
	});
	if (!values.length) {
		const placeholder = toggle.getAttribute('data-placeholder');
		values.push(placeholder || '');
	}
	toggle.textContent = values.join(', ');
});


// Form required asterix on .form-group wrappers.
// (FORM_INPUT_SELECTOR is declared in dropdown.js, which the build pipeline
// concatenates before input.js.)
document.addEventListener('DOMContentLoaded', function() {
	document.querySelectorAll(FORM_INPUT_SELECTOR + '[required]').forEach(input => {
		const group = input.closest('.form-group');
		if (group) group.classList.add('required');
	});
});

// Dropdown Select: keep the visible label in sync and close the menu on input.
document.addEventListener('input', function(e) {
	if (!e.target.matches('.dropdown .form-select + .dropdown-menu ' + FORM_INPUT_SELECTOR)) return;
	const dropdown = e.target.closest('.dropdown');
	if (!dropdown) return;
	const values = [];
	dropdown.querySelectorAll(FORM_INPUT_SELECTOR + ':checked').forEach(inp => {
		const name = inp.getAttribute('data-name') || (inp.parentElement ? inp.parentElement.textContent : '');
		if (inp.matches('input[type="checkbox"]')) {
			values.push(name);
		} else {
			values.length = 0;
			values.push(name);
		}
	});
	if (!values.length) {
		const placeholder = dropdown.getAttribute('data-placeholder');
		values.push(placeholder || '');
	}
	const select = dropdown.querySelector('.form-select');
	if (select) select.textContent = values.join(', ');
	dropdown.classList.remove('open');
});

// Mirror .trigger('input') on initial load so the label is set.
document.addEventListener('DOMContentLoaded', function() {
	document.querySelectorAll('.dropdown .form-select + .dropdown-menu ' + FORM_INPUT_SELECTOR).forEach(inp => {
		inp.dispatchEvent(new Event('input', { bubbles: true }));
	});
});

// Input Number Decimals (data-decimals)
document.addEventListener('change', function(e) {
	if (!e.target.matches('input[type="number"][data-decimals]')) return;
	const value = parseFloat(e.target.value);
	const decimals = e.target.getAttribute('data-decimals');
	if (decimals !== '' && decimals != null) {
		e.target.value = value.toFixed(parseInt(decimals, 10));
	}
});


// Form Input Tags — replaces <input data-toggle="tags"> with a chip-style editor.
document.addEventListener('DOMContentLoaded', function() {

	document.querySelectorAll('input[data-toggle="tags"]').forEach(originalInput => {
		const wrapper = document.createElement('div');
		wrapper.className = 'form-input';
		wrapper.innerHTML = [
			'<ul class="tokens">',
			'	<span class="input" contenteditable></span>',
			'</ul>',
		].join('\n');
		const ul = wrapper.querySelector('ul.tokens');
		const editable = wrapper.querySelector('.input');

		const tags = [];

		function addTag(value) {
			value = (value || '').trim();
			if (!value) return;
			tags.push(value);
			const li = document.createElement('li');
			li.className = 'tag';
			li.innerHTML = '<span class="value"></span><span class="remove">x</span>';
			li.querySelector('.value').textContent = value;
			ul.insertBefore(li, editable);
			originalInput.dispatchEvent(new Event('change', { bubbles: true }));
		}

		function removeTag(value) {
			const idx = tags.indexOf(value);
			if (idx !== -1) tags.splice(idx, 1);
			ul.querySelectorAll('.tag .value').forEach(v => {
				if (v.textContent === value) {
					const li = v.closest('.tag');
					if (li) li.remove();
				}
			});
			originalInput.dispatchEvent(new Event('change', { bubbles: true }));
		}

		// Seed from existing value.
		(originalInput.value || '').split(/\s*,\s*/).filter(Boolean).forEach(addTag);

		editable.addEventListener('keypress', function(e) {
			if (e.which === 44 || e.which === 13) {
				e.preventDefault();
				addTag(editable.textContent);
				editable.textContent = '';
			}
		});

		editable.addEventListener('blur', function() {
			addTag(editable.textContent);
			editable.textContent = '';
		});

		ul.addEventListener('click', function(e) {
			if (!e.target.matches('.remove')) return;
			const li = e.target.closest('.tag');
			if (!li) return;
			const val = li.querySelector('.value');
			removeTag(val ? val.textContent : '');
		});

		originalInput.addEventListener('change', function() {
			originalInput.value = tags.join(',');
		});

		originalInput.style.display = 'none';
		originalInput.insertAdjacentElement('afterend', wrapper);
	});

});


/*
	Litebox — vanilla JS port of the jQuery lightbox plugin.
	Behavior:
	  - data-toggle="litebox|modal|lightbox" anchors open a modal
	  - supports images, iframes, videos, YouTube, raw files, ajax, inline content
	  - keyboard navigation (Esc / ← / →), backdrop click to close
	  - gallery navigation when [data-gallery="..."] is set
*/

(function() {
	'use strict';

	const DEFAULTS = {
		closeOnClick: 'backdrop',
		enableKeyboard: true,
		loading: '<div class="loader" style="width: 128px; height: 128px; opacity: 0.5;"></div>',
		persist: false,
		closeIcon: '\u2716',
		seamless: false,
		width: '',
		height: '',
		maxWidth: '',
		maxHeight: '',
		requireWindowWidth: null,
		previousIcon: '\u25C0',
		nextIcon: '\u25B6',
		galleryFadeIn: 100,
		galleryFadeOut: 300,
	};

	let nextId = 0;
	const opened = [];

	function readData(el) {
		if (!el || !el.dataset) return {};
		const out = {};
		for (const key in el.dataset) {
			out[key] = el.dataset[key];
		}
		return out;
	}

	function loadImage(url) {
		return new Promise(resolve => {
			const img = new Image();
			img.alt = '';
			img.onload = () => resolve(img);
			img.onerror = () => {
				const div = document.createElement('div');
				div.textContent = 'Failed to load image';
				resolve(div);
			};
			img.src = url;
		});
	}

	function loadIframe(url) {
		return new Promise(resolve => {
			const iframe = document.createElement('iframe');
			iframe.src = url;
			iframe.style.display = 'none';
			iframe.addEventListener('load', () => {
				iframe.style.display = '';
				resolve(iframe);
			});
			resolve(iframe);
		});
	}

	function loadVideo(url) {
		const extMatch = url.match(/\.(mp4|webm)(\?|$)/i);
		const ext = extMatch ? extMatch[1] : 'mp4';
		const video = document.createElement('video');
		video.controls = true;
		const source = document.createElement('source');
		source.src = url;
		source.type = 'video/' + ext;
		video.appendChild(source);
		return new Promise(resolve => {
			video.addEventListener('loadeddata', () => resolve(video));
			video.addEventListener('error', () => {
				const div = document.createElement('div');
				div.textContent = 'Failed to load video';
				resolve(div);
			});
			resolve(video);
		});
	}

	function loadYouTube(url) {
		const videoId =
			(url.match(/youtu\.be\/([\w-]{11})/) || [])[1] ||
			(url.match(/[?&]v=([\w-]{11})/) || [])[1] ||
			(url.match(/embed\/([\w-]{11})/) || [])[1] ||
			(url.match(/\/v\/([\w-]{11})/) || [])[1] ||
			(url.match(/([\w-]{11})/) || [])[1] || null;
		const iframe = document.createElement('iframe');
		if (videoId) {
			iframe.src = 'https://www.youtube-nocookie.com/embed/' + videoId;
			iframe.setAttribute('allowfullscreen', 'true');
			iframe.style.cssText = 'display: none; height: 50vh; aspect-ratio: 16/9;';
		} else {
			iframe.textContent = 'Failed to extract YouTube video ID';
		}
		return new Promise(resolve => {
			if (iframe.tagName === 'IFRAME') {
				iframe.addEventListener('load', () => {
					iframe.style.display = '';
					resolve(iframe);
				});
			} else {
				iframe.style.display = '';
				resolve(iframe);
			}
		});
	}

	function loadRaw(url) {
		return new Promise(resolve => {
			const div = document.createElement('div');
			div.style.whiteSpace = 'pre-wrap';
			div.style.maxWidth = '90vw';
			fetch(url).then(r => r.text()).then(text => {
				div.textContent = text;
				resolve(div);
			}).catch(() => {
				const err = document.createElement('div');
				err.textContent = 'Failed to load file';
				resolve(err);
			});
		});
	}

	function loadAjax(url) {
		return new Promise((resolve, reject) => {
			const container = document.createElement('div');
			const parts = url.split('#');
			const fetchUrl = parts[0];
			const hashSel = parts[1] ? '#' + parts[1] : '';
			fetch(fetchUrl).then(r => {
				if (!r.ok) throw new Error(r.statusText);
				return r.text();
			}).then(html => {
				container.innerHTML = html;
				if (hashSel) {
					const found = container.querySelector(hashSel);
					resolve(found ? found : container);
				} else {
					resolve(container);
				}
			}).catch(err => reject(err));
		});
	}

	function loadInline(html) {
		const div = document.createElement('div');
		div.innerHTML = html.trim();
		return Promise.resolve(div);
	}

	function determineContent(instance, e) {
		const ct = instance.$currentTarget;
		const targetStr = (typeof instance.target === 'string')
			? instance.target
			: (ct ? (ct.dataset.target || ct.getAttribute('href')) : '');
		const data = targetStr || '';

		if (data instanceof Element) {
			return Promise.resolve(data);
		}

		if (!data) return Promise.resolve(null);

		if (/\.(a?png|avif|bmp|gif|ico|jpe?g|jp2|svg|tiff?|webp)(\?\S*)?$/i.test(data)) {
			return loadImage(data);
		}

		if (/^\s*<[\w!][^<]*>/.test(data)) {
			return loadInline(data);
		}

		if (/\.(mp4|webm)(\?\S*)?(\?|$)/i.test(data)) {
			return loadVideo(data);
		}

		if (/^(https?:\/\/)?(www\.)?(youtube\.com|youtube-nocookie\.com|youtu\.?be)\//.test(data)) {
			return loadYouTube(data);
		}

		if (/\.(log|md|txt)(\?\S*)?(\?|$)/i.test(data)) {
			return loadRaw(data);
		}

		if (/^https?:\/\//i.test(data)) {
			return loadIframe(data);
		}

		return loadAjax(data);
	}

	function setContent(instance, content) {
		instance.instance.classList.remove('litebox-loading');
		const modalBox = instance.instance.querySelector('.litebox-modal');
		modalBox.innerHTML = '';
		if (content instanceof Element) {
			content.style.display = '';
			modalBox.appendChild(content);
		} else if (typeof content === 'string') {
			const div = document.createElement('div');
			div.innerHTML = content;
			modalBox.appendChild(div);
		}
		instance.modal = content instanceof Element ? content : modalBox.firstElementChild;
		if (instance.options.closeIcon) {
			const close = document.createElement('div');
			close.className = 'litebox-close';
			close.textContent = instance.options.closeIcon;
			modalBox.insertBefore(close, modalBox.firstChild);
		}
	}

	function beforeOpen(instance) {
		instance.previouslyActive = document.activeElement;
		const tabbableSelector = 'a, input, select, textarea, iframe, button, [contentEditable=true]';
		instance.previouslyTabbable = Array.from(document.querySelectorAll(tabbableSelector))
			.filter(el => !el.hasAttribute('tabindex') && !instance.instance.contains(el));
		instance.previouslyWithTabIndex = Array.from(document.querySelectorAll('[tabindex]'))
			.filter(el => el.getAttribute('tabindex') !== '-1');
		instance.previousWithTabIndices = instance.previouslyWithTabIndex.map(el => el.getAttribute('tabindex'));
		instance.previouslyWithTabIndex.concat(instance.previouslyTabbable).forEach(el => el.setAttribute('tabindex', -1));
		if (document.activeElement && document.activeElement.blur) {
			document.activeElement.blur();
		}
		return true;
	}

	function afterContent(instance) {
		instance.instance.querySelectorAll('[autofocus]:not([disabled])').forEach(el => el.focus());
		if (instance.$source && instance.currentIndex() > 0) {
			const prev = document.createElement('div');
			prev.className = 'litebox-previous';
			const span = document.createElement('span');
			span.textContent = instance.options.previousIcon;
			prev.appendChild(span);
			prev.addEventListener('click', e => {
				instance.instance.dispatchEvent(new CustomEvent('previous'));
				e.preventDefault();
			});
			instance.instance.querySelector('.litebox-modal').appendChild(prev);
		}
		if (instance.$source && instance.currentIndex() < instance.$source.length - 1) {
			const next = document.createElement('div');
			next.className = 'litebox-next';
			const span = document.createElement('span');
			span.textContent = instance.options.nextIcon;
			next.appendChild(span);
			next.addEventListener('click', e => {
				instance.instance.dispatchEvent(new CustomEvent('next'));
				e.preventDefault();
			});
			instance.instance.querySelector('.litebox-modal').appendChild(next);
		}
	}

	function afterOpen(instance) {
		instance.instance.addEventListener('next', () => instance.navigateTo(instance.currentIndex() + 1));
		instance.instance.addEventListener('previous', () => instance.navigateTo(instance.currentIndex() - 1));

		if (typeof PointerEvent !== 'undefined') {
			let startX = 0;
			instance.instance.addEventListener('pointerdown', e => { startX = e.clientX; });
			instance.instance.addEventListener('pointerup', e => {
				const endX = e.clientX;
				const diffX = startX - endX;
				if (Math.abs(diffX) > 30) {
					instance.instance.dispatchEvent(new CustomEvent(diffX > 0 ? 'next' : 'previous'));
				}
			});
			instance.instance.classList.add('litebox-swipe-aware');
		}

		return true;
	}

	function beforeClose(instance) {
		return true;
	}

	function afterClose(instance) {
		instance.previouslyTabbable.forEach(el => el.removeAttribute('tabindex'));
		instance.previouslyWithTabIndex.forEach((el, i) => {
			el.setAttribute('tabindex', instance.previousWithTabIndices[i] != null ? instance.previousWithTabIndices[i] : '');
		});
		if (instance.previouslyActive && instance.previouslyActive.focus) {
			instance.previouslyActive.focus();
		}
	}

	function pruneOpened(remove) {
		for (let i = opened.length - 1; i >= 0; i--) {
			const lb = opened[i];
			if (lb === remove || !document.body.contains(lb.instance)) {
				opened.splice(i, 1);
			}
		}
	}

	function current() {
		return opened.length ? opened[opened.length - 1] : null;
	}

	function makeInstance(target, options) {
		const id = nextId++;
		const opts = Object.assign({}, DEFAULTS, options || {});
		const root = document.createElement('div');
		root.className = 'litebox litebox-loading';
		const modal = document.createElement('div');
		modal.className = 'litebox-modal' + (opts.seamless ? ' litebox-seamless' : '');
		modal.innerHTML = opts.loading;
		root.appendChild(modal);

		const instance = {
			id,
			target,
			modal,
			instance: root,
			options: opts,
			previouslyActive: null,
			previouslyTabbable: [],
			previouslyWithTabIndex: [],
			previousWithTabIndices: [],
			$currentTarget: null,
			$source: null,
			currentIndex: function() {
				if (!this.$source) return -1;
				return this.$source.indexOf(this.$currentTarget);
			},
		};

		const isOutsideModal = (e) => {
			const r = modal.getBoundingClientRect();
			return e.clientX < r.left || e.clientX > r.right ||
				e.clientY < r.top || e.clientY > r.bottom;
		};

		let mousedownOutsideModal = false;
		root.addEventListener('mousedown', e => {
			mousedownOutsideModal = isOutsideModal(e);
		});
		root.addEventListener('mouseup', e => {
			if (mousedownOutsideModal && isOutsideModal(e) && opts.closeOnClick === 'backdrop') {
				if (e.target.closest('.litebox-previous, .litebox-next')) return;
				instance.close(e);
				e.preventDefault();
			}
		});
		root.addEventListener('click', e => {
			if (e.defaultPrevented) return;
			if (opts.closeOnClick === 'anywhere' || e.target.matches('.litebox-close')) {
				instance.close(e);
				e.preventDefault();
			}
		});

		// Bind public methods.
		instance.close = function(e) { return close(instance); };
		instance.navigateTo = function(i) { return navigateTo(instance, i); };

		return instance;
	}

	function open(instance, e) {
		if (e && (e.ctrlKey || e.shiftKey)) return Promise.resolve(false);
		if (instance.options.requireWindowWidth && instance.options.requireWindowWidth > window.innerWidth) return Promise.resolve(false);
		beforeOpen(instance);
		document.body.appendChild(instance.instance);
		if (e && e.defaultPrevented) {
			instance.instance.remove();
			return Promise.reject();
		}
		if (e) e.preventDefault();
		document.body.classList.add('litebox-open');
		document.querySelectorAll('.litebox').forEach(b => b.classList.remove('active'));
		instance.instance.classList.add('active');
		opened.push(instance);

		requestAnimationFrame(() => instance.instance.classList.remove('litebox-loading'));

		return determineContent(instance, e).then(content => {
			if (!content) return null;
			setContent(instance, content);
			const o = instance.options;
			const modalBox = instance.instance.querySelector('.litebox-modal');
			if (o.width) modalBox.style.width = o.width;
			if (o.height) modalBox.style.height = o.height;
			if (o.maxWidth) modalBox.style.maxWidth = o.maxWidth;
			if (o.maxHeight) modalBox.style.maxHeight = o.maxHeight;
			afterContent(instance);
			afterOpen(instance);
			return instance;
		});
	}

	function close(instance) {
		if (beforeClose(instance) === false) return Promise.reject();
		pruneOpened(instance);
		instance.instance.style.display = 'none';
		instance.instance.remove();
		afterClose(instance);
		const remaining = document.querySelectorAll('.litebox');
		if (remaining.length) remaining[remaining.length - 1].classList.add('active');
		if (!document.querySelector('.litebox')) {
			document.body.classList.remove('litebox-open');
		}
		return Promise.resolve();
	}

	function navigateTo(instance, index) {
		if (!instance.$source) {
			console.warn('Gallery navigation is not available');
			return Promise.resolve();
		}
		const len = instance.$source.length;
		index = ((index % len) + len) % len;
		instance.instance.classList.add('litebox-loading');
		instance.$currentTarget = instance.$source[index];
		return determineContent(instance).then(content => {
			if (!content) return;
			setContent(instance, content);
			afterContent(instance);
		});
	}

	// Keyboard navigation
	document.addEventListener('keyup', e => {
		const currentInstance = current();
		if (!currentInstance || !currentInstance.options.enableKeyboard) return;
		switch (e.keyCode) {
			case 27: e.preventDefault(); currentInstance.close(e); break;
			case 37: e.preventDefault(); currentInstance.instance.dispatchEvent(new CustomEvent('previous')); break;
			case 39: e.preventDefault(); currentInstance.instance.dispatchEvent(new CustomEvent('next')); break;
		}
	});

	// Data API: delegate clicks on [data-toggle="litebox|modal|lightbox"].
	document.addEventListener('click', function(e) {
		if (e.defaultPrevented) return;
		const trigger = e.target.closest('[data-toggle="litebox"], [data-toggle="modal"], [data-toggle="lightbox"]');
		if (!trigger) return;
		const target = trigger.dataset.target || trigger.getAttribute('href') || null;
		const opts = readData(trigger);
		const persisted = trigger.__liteboxPersisted;
		let inst;
		if (persisted) {
			inst = persisted;
		} else {
			inst = makeInstance(target, opts);
			trigger.__liteboxPersisted = inst;
		}
		inst.$currentTarget = trigger;
		if (trigger.dataset.gallery) {
			inst.$source = Array.from(document.querySelectorAll('[data-gallery="' + trigger.dataset.gallery + '"]'));
		} else {
			inst.$source = [trigger];
		}
		if (trigger.blur) trigger.blur();
		open(inst, e);
	});

	// Expose Litebox as a public global for users who want to control
	// it programmatically.
	window.Litebox = {
		DEFAULTS,
		opened,
		current,
		open: function(target, options) {
			const inst = makeInstance(target, options);
			return open(inst);
		},
		close: function() {
			const c = current();
			if (c) c.close();
		},
	};

})();


// Dismissable alerts — close button removes the .alert.
document.addEventListener('click', function(e) {
	const closeBtn = e.target.closest('.alert .close');
	if (!closeBtn) return;
	e.preventDefault();
	const alert = closeBtn.closest('.alert');
	if (!alert) return;
	alert.style.transition = 'opacity .15s';
	alert.style.opacity = '0';
	setTimeout(() => alert.remove(), 150);
});


// Off-Canvas Sidebar (data-toggle="offcanvas")
document.addEventListener('click', function(e) {
	const btn = e.target.closest('[data-toggle="offcanvas"]');
	if (!btn) return;
	const navbar = btn.closest('.navbar');
	if (!navbar) return;
	navbar.classList.toggle('expanded');
	const isExpanded = navbar.classList.contains('expanded');
	document.body.classList.toggle('offcanvas-open', isExpanded);
	document.body.style.overflow = isExpanded ? 'hidden' : '';
	btn.setAttribute('aria-expanded', String(isExpanded));
});


// Password Strength meter (data-toggle="password-strength")
document.addEventListener('input', function(e) {
	const input = e.target;
	if (!input.matches('input[type="password"][data-toggle="password-strength"]')) return;

	// Remove any existing meter.
	const previous = input.parentElement
		? input.parentElement.querySelectorAll(':scope > meter')
		: [];
	previous.forEach(m => m.remove());

	if (!input.value) return;

	const numbers    = (input.value.match(/[0-9]/g) || []).length;
	const lowercases = (input.value.match(/[a-z]/g) || []).length;
	const uppercases = (input.value.match(/[A-Z]/g) || []).length;
	const symbols    = (input.value.match(/[^\w]/g) || []).length;
	const score = (numbers * 9) + (lowercases * 11.25) + (uppercases * 11.25) + (symbols * 15)
		+ (numbers ? 10 : 0) + (lowercases ? 10 : 0) + (uppercases ? 10 : 0) + (symbols ? 10 : 0);

	const meter = document.createElement('meter');
	meter.min = '0';
	meter.low = '80';
	meter.high = '120';
	meter.optimum = '150';
	meter.max = '150';
	meter.value = String(score);
	meter.style.position = 'absolute';
	meter.style.bottom = '-1em';
	meter.style.width = '100%';
	meter.style.height = '1em';

	if (input.parentElement) {
		input.parentElement.insertBefore(meter, input.nextSibling);
	} else {
		input.insertAdjacentElement('afterend', meter);
	}
});


// Placeholder — render an aspect-ratio badge inside .placeholder elements.
const placeholders = [];

function parseAspectRatio(value) {
	const m = /^([0-9.]+):([0-9.]+)$/.exec(value);
	if (!m) return [1, 1];
	return [parseFloat(m[1]) || 1, parseFloat(m[2]) || 1];
}

function refreshPlaceholder(el) {
	const aspectRatio = el.dataset.aspectRatio || '1:1';
	const [aw, ah] = parseAspectRatio(aspectRatio);
	const width = el.clientWidth || el.parentElement?.clientWidth || 0;
	const height = aw ? Math.round(width * (ah / aw)) : Math.round(width);
	const w = Math.round(width);
	const h = Math.round(height);
	el.textContent = w + '\u00d7' + h + ' (' + aspectRatio + ')';
	el.style.fontSize = Math.round(h / 10) + 'px';
	el.style.width = '100%';
	el.style.height = h + 'px';
}

document.addEventListener('DOMContentLoaded', function() {
	document.querySelectorAll('.placeholder').forEach(el => {
		placeholders.push(el);
		refreshPlaceholder(el);
	});
});

window.addEventListener('resize', function() {
	placeholders.forEach(refreshPlaceholder);
});


// Number Formatting
Number.prototype.toText = function(decimals = 0) {
	var n = this,
		c = decimals,
		d = '.',
		t = ',',
		s = n < 0 ? '-' : '',
		i = parseInt(n = Math.abs(+n || 0).toFixed(c)) + '',
		f = n - i,
		j = (j = i.length) > 3 ? j % 3 : 0;

	return s + (j ? i.substring(0, j) + t : '') + i.substring(j).replace(/(\d{3})(?=\d)/g, '$1' + t) + ((c && f) ? d + Math.abs(f).toFixed(c).slice(2) : '');
};

// Money Formatting
Number.prototype.toMoney = function(auto_decimals = true) {
	var n = this,
		c = _env.currency.decimals || 2,
		d = _env.language.decimal_point || '.',
		t = _env.language.thousands_separator || ',',
		p = _env.currency.prefix || '',
		x = _env.currency.suffix || '',
		s = n < 0 ? '-' : '',
		i = parseInt(n = Math.abs(+n || 0).toFixed(c)) + '',
		f = n - i,
		j = (j = i.length) > 3 ? j % 3 : 0;

	if (auto_decimals && f === 0) {
		c = 0;
	}

	return s + p + (j ? i.substring(0, j) + t : '') + i.substring(j).replace(/(\d{3})(?=\d)/g, '$1' + t) + (c ? d + Math.abs(f).toFixed(c).slice(2) : '') + x;
};

// Escape HTML
String.prototype.escapeHTML = function() {

	let entityMap = {
		'&': '&amp;',
		'<': '&lt;',
		'>': '&gt;',
		'"': '&quot;',
		"'": '&#39;',
		'/': '&#x2F;',
		'`': '&#x60;',
	};

	return this.replace(/[&<>"'\/]/g, function (s) {
		return entityMap[s];
	});
};

// Escape Attribute
String.prototype.escapeAttr = function() {
	return this.escapeHTML().replace(/\r\n?|\n/g, '\\n');
};

// Scroll Up — show button after 300px, smooth-scroll on click.
document.addEventListener('DOMContentLoaded', function() {
	const btn = document.getElementById('scroll-up');
	if (!btn) return;

	let visible = false;
	window.addEventListener('scroll', function() {
		const show = window.scrollY > 300;
		if (show === visible) return;
		visible = show;
		btn.style.display = show ? '' : 'none';
	}, { passive: true });

	btn.addEventListener('click', function(e) {
		e.preventDefault();
		if (window.scrollTo) {
			try {
				window.scrollTo({ top: 0, behavior: 'smooth' });
				return;
			} catch (_) { /* fall through */ }
		}
		document.documentElement.scrollTop = 0;
		document.body.scrollTop = 0;
	});
});


// Data-Table: checkbox toggle, row-click, shift-select, sortable.
document.addEventListener('click', function(e) {

	// 1) Header checkbox toggle
	const toggle = e.target.closest('.data-table [data-toggle="checkbox-toggle"], .data-table .checkbox-toggle');
	if (toggle) {
		const table = toggle.closest('.data-table');
		if (!table) return;
		const checkboxes = table.querySelectorAll('tbody td:first-child input[type="checkbox"]');
		checkboxes.forEach(checkbox => {
			checkbox.checked = !checkbox.checked;
			checkbox.dispatchEvent(new Event('change', { bubbles: true }));
		});
		return;
	}

	// 2) Row click — toggle first checkbox in row
	const tr = e.target.closest('.data-table tbody tr');
	if (tr) {
		if (e.target.closest('a')) return;
		if (e.target.matches('.btn, input, select, textarea, button, th, .icon-star, .icon-star-o, th *')) return;
		const cb = tr.querySelector('input[type="checkbox"], input[type="radio"]');
		if (cb) cb.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true }));
	}
});

// Shift-select state — must be module-level.
let lastTickedCheckbox = null;

document.addEventListener('click', function(e) {
	if (e.target.matches('.data-table td:first-child input[type="checkbox"]')) {
		const cb = e.target;
		const all = Array.from(document.querySelectorAll('.data-table td:first-child input[type="checkbox"]'));

		if (!lastTickedCheckbox) {
			lastTickedCheckbox = cb;
			return;
		}

		if (e.shiftKey) {
			const start = all.indexOf(cb);
			const end = all.indexOf(lastTickedCheckbox);
			const lo = Math.min(start, end);
			const hi = Math.max(start, end);
			for (let i = lo; i <= hi; i++) {
				all[i].checked = lastTickedCheckbox.checked;
			}
		}

		lastTickedCheckbox = cb;
	}
});

// Data-Table Sorting (Page Reload)
document.addEventListener('click', function(e) {
	const th = e.target.closest('.table-sortable thead th[data-sort]');
	if (!th) return;
	const params = {};
	window.location.search.replace(/[?&]+([^=&]+)=([^&]*)/gi, function(str, key, value) {
		params[key] = value;
	});
	params.sort = th.getAttribute('data-sort');
	window.location.search = new URLSearchParams(params).toString();
});


// Tabs (data-toggle="tab") - delegated activation.
function selectTab(container, link) {
	container.querySelectorAll('.active').forEach(el => el.classList.remove('active'));
	if (link.classList.contains('tab-item')) {
		link.classList.add('active');
	}
	const parent = link.closest('.tab-item');
	if (parent) parent.classList.add('active');
	const href = link.getAttribute('href');
	const target = href ? container.querySelector(href) : null;
	if (target) target.style.display = '';
	container.querySelectorAll(':scope > *').forEach(sib => {
		if (sib !== target) sib.style.display = 'none';
	});
}

function initTabs(root) {
	root.querySelectorAll('[data-toggle="tab"]').forEach(link => {
		link.addEventListener('click', function(e) {
			e.preventDefault();
			if (link.getAttribute('href')) {
				const hash = link.getAttribute('href');
				history.replaceState(null, null, hash);
			}
			selectTab(root, link);
		});
	});
	const active = root.querySelector('.active');
	if (!active) {
		const first = root.querySelector('[data-toggle="tab"]');
		if (first) selectTab(root, first);
	} else if (active.matches('[data-toggle="tab"]')) {
		selectTab(root, active);
	}
}

document.addEventListener('DOMContentLoaded', function() {
	document.querySelectorAll('.tabs').forEach(initTabs);
	if (document.location.hash && document.location.hash.match(/^#tab-/)) {
		const target = document.querySelector('[data-toggle="tab"][href="' + document.location.hash + '"]');
		if (target) {
			const container = target.closest('.tabs');
			if (container) selectTab(container, target);
		}
	}
});


// Easing helpers removed — the framework no longer ships jQuery,
// and scroll animations now use the native smooth-scroll API.
// This file is intentionally empty so the gulp concat pipeline
// remains unchanged.


/* Minimal waitFor() implementation
	Calls callback when objectName is defined in the global scope
	waitTime is the time between retries, in milliseconds (default 50ms)
	retries is the number of times to retry before giving up (default 100)
 */
window.waitFor = (objectName, callback, waitTime=50, retries=100) => {

	if (typeof(objectName) !== 'string') {
		throw new TypeError('First argument to waitFor() must be a string');
	}

	if (typeof(window[objectName]) !== 'undefined') {
		callback(window[objectName]);

	} else if (retries > 0) {

		setTimeout(() => {
			waitFor(objectName, callback, waitTime, --retries);
		}, waitTime);

	} else {
		console.warn(`waitFor(${objectName}) timed out`);
	}
};
