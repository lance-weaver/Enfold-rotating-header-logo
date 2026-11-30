/**
 * Keyboard and click behavior for server-rendered Combo Posts tabs.
 * The static embed includes the same behavior in combo-posts.js.
 */
(function () {
	'use strict';

	function panelsFor(tab) {
		var list = tab.closest('[role="tablist"]');
		var root = list ? list.closest('.ee-combo') : null;
		if (!root) {
			return [];
		}
		return Array.prototype.slice.call(root.querySelectorAll('[role="tab"]'));
	}

	function selectTab(tab) {
		var tabs = panelsFor(tab);
		tabs.forEach(function (el) {
			var on = el === tab;
			el.setAttribute('aria-selected', on ? 'true' : 'false');
			el.tabIndex = on ? 0 : -1;
			var panel = document.getElementById(el.getAttribute('aria-controls'));
			if (!panel) {
				return;
			}
			if (on) {
				panel.removeAttribute('hidden');
			} else {
				panel.setAttribute('hidden', '');
			}
		});
	}

	document.addEventListener('click', function (event) {
		var tab = event.target && event.target.closest ? event.target.closest('.ee-combo [role="tab"]') : null;
		if (!tab) {
			return;
		}
		selectTab(tab);
	});

	document.addEventListener('keydown', function (event) {
		var tab = event.target && event.target.closest ? event.target.closest('.ee-combo [role="tab"]') : null;
		if (!tab) {
			return;
		}
		var keys = ['ArrowLeft', 'ArrowRight', 'Home', 'End'];
		if (keys.indexOf(event.key) === -1) {
			return;
		}
		var tabs = panelsFor(tab);
		var index = tabs.indexOf(tab);
		if (event.key === 'ArrowLeft') {
			index = (index - 1 + tabs.length) % tabs.length;
		} else if (event.key === 'ArrowRight') {
			index = (index + 1) % tabs.length;
		} else if (event.key === 'Home') {
			index = 0;
		} else if (event.key === 'End') {
			index = tabs.length - 1;
		}
		event.preventDefault();
		tabs[index].focus();
		selectTab(tabs[index]);
	});
})();
