/**
 * Shared loading / empty / error messages for Elementor select2 controls
 * whose options are loaded asynchronously.
 *
 * While a control is loading (or failed), its dropdown message shows
 * "Loading…" (or the error text) instead of select2's "No results found".
 * Once loaded, select2's normal messages apply again, so "No results found"
 * only appears when the response really had no options (or a search has no match).
 */
(function ($) {
  'use strict';

  var STATE_KEY = 'eyeonAsyncSelectState';
  var BOUND_KEY = 'eyeonAsyncSelectBound';

  var DEFAULT_TEXT = {
    loading: 'Loading…',
    error: "Couldn't load options"
  };

  function getSelect2(select) {
    return $(select).data('select2') || null;
  }

  // Replace the noResults translation on this one select2 instance only.
  // The default English translation object is shared by every select2 on the
  // page, so it must never be modified directly.
  function installMessageOverride(select) {
    var instance = getSelect2(select);
    if (!instance || !instance.options || typeof instance.options.get !== 'function') {
      return;
    }
    var translations = instance.options.get('translations');
    if (!translations || typeof translations.get !== 'function' || translations.eyeonAsyncSelect) {
      return;
    }
    var wrapped = {
      eyeonAsyncSelect: true,
      get: function (key) {
        if (key === 'noResults') {
          var state = $(select).data(STATE_KEY);
          if (state && state.status !== 'loaded') {
            return function () {
              return state.text;
            };
          }
        }
        return translations.get(key);
      },
      all: function () {
        return typeof translations.all === 'function' ? translations.all() : {};
      }
    };
    instance.options.set('translations', wrapped);
  }

  function isOpen(instance) {
    return !!(instance && instance.isOpen && instance.isOpen());
  }

  // The search term the user has typed in the open dropdown, if any.
  function currentTerm(instance) {
    var $field = instance.$dropdown ? instance.$dropdown.find('.select2-search__field') : null;
    if ((!$field || !$field.length) && instance.$container) {
      $field = instance.$container.find('.select2-search__field');
    }
    return $field && $field.length ? ($field.val() || '') : '';
  }

  // If the dropdown is open right now, rebuild its results from the <option>s
  // that are in the select now (options are appended after the request
  // finishes), keeping the typed search term and focus. Only rewriting the
  // message text would leave the old, empty result list on screen, which then
  // reads "No results found" until the dropdown is closed and opened again.
  function refreshOpenResults(select) {
    var instance = getSelect2(select);
    if (!isOpen(instance)) {
      return;
    }
    var term = currentTerm(instance);
    instance.trigger('query', { term: term });
  }

  // Update only the message text of an open dropdown (used when it is opened).
  function refreshOpenMessage(select) {
    var instance = getSelect2(select);
    if (!isOpen(instance)) {
      return;
    }
    var $message = instance.$results ? instance.$results.find('.select2-results__message') : $();
    if (!$message.length) {
      return;
    }
    var state = $(select).data(STATE_KEY);
    if (state && state.status !== 'loaded') {
      $message.text(state.text);
    } else if (instance.options && instance.options.get('translations')) {
      var noResults = instance.options.get('translations').get('noResults');
      if (typeof noResults === 'function') {
        $message.text(noResults());
      }
    }
  }

  function bind(select) {
    var $select = $(select);
    if ($select.data(BOUND_KEY)) {
      return;
    }
    $select.data(BOUND_KEY, true);
    // select2 may be (re)created by Elementor; make sure the override is in place when opened.
    $select.on('select2:open.eyeonAsyncSelect', function () {
      installMessageOverride(select);
      window.setTimeout(function () {
        refreshOpenMessage(select);
      }, 0);
    });
  }

  function setState(selects, status, text) {
    $(selects).each(function () {
      var select = this;
      bind(select);
      $(select).data(STATE_KEY, { status: status, text: text });
      installMessageOverride(select);
      refreshOpenResults(select);
    });
  }

  window.eyeonAsyncSelect = {
    loading: function (selects, text) {
      setState(selects, 'loading', text || DEFAULT_TEXT.loading);
    },
    error: function (selects, text) {
      setState(selects, 'error', text || DEFAULT_TEXT.error);
    },
    loaded: function (selects) {
      setState(selects, 'loaded', null);
    }
  };
})(jQuery);
