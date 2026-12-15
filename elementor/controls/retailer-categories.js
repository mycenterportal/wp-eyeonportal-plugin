jQuery(function ($) {
  // Cache the categories for this editor session so re-opening or re-selecting
  // the widget shows them straight away instead of "Loading…" again.
  let cachedCategories = null;
  let pendingRequest = null;

  const labels = {
    error: "Couldn't load categories"
  };

  function fetchCategories() {
    if (cachedCategories) {
      return $.Deferred().resolve(cachedCategories).promise();
    }
    if (pendingRequest) {
      return pendingRequest;
    }
    pendingRequest = $.ajax({
      url: categoriesCustomData.ajaxurl + '?api=' + categoriesCustomData.api_endpoint,
      data: {
        action: 'eyeon_api_request',
        nonce: categoriesCustomData.nonce,
        apiUrl: categoriesCustomData.api_endpoint,
        force_refresh: true,
        paginated_data: true,
        params: {
          group: true
        }
      },
      method: 'POST',
      dataType: 'json',
      xhrFields: {
        withCredentials: true
      }
    }).then(function (response) {
      pendingRequest = null;
      if (response && Array.isArray(response.items)) {
        cachedCategories = response.items;
        return cachedCategories;
      }
      return $.Deferred().reject().promise();
    }, function () {
      pendingRequest = null;
      return $.Deferred().reject().promise();
    });
    return pendingRequest;
  }

  function fillSelect(entry, items) {
    // Remove options added by an earlier open so they are not duplicated.
    entry.select.find('option').remove();
    $.each(items, function (index, item) {
      const selected = entry.selected.includes(item.id);
      const option = new Option(item.name, item.id, false, selected)
      entry.select.append(option);
    });
    entry.select.trigger('change');
  }

  elementor.hooks.addAction('panel/open_editor/widget', function (panel, model, view) {
    const widgetName = model.attributes.widgetType;

    if (widgetName === 'eyeon_stores_widget') {
      const categorySelects = [
        {
          select: $('.elementor-control-retailer_categories select'),
          selected: model.attributes.settings.attributes.retailer_categories
        },
        {
          select: $('.elementor-control-retailer_exclude_categories select'),
          selected: model.attributes.settings.attributes.retailer_exclude_categories
        }
      ].map(function (entry) {
        entry.selected = (entry.selected || []).map(function (item) {
          return parseInt(item);
        });
        return entry;
      });

      const selects = categorySelects.map(function (entry) {
        return entry.select.get(0);
      }).filter(Boolean);

      if (!cachedCategories) {
        window.eyeonAsyncSelect.loading(selects);
      }

      fetchCategories().then(function (items) {
        categorySelects.forEach(function (entry) {
          fillSelect(entry, items);
        });
        window.eyeonAsyncSelect.loaded(selects);
      }, function () {
        window.eyeonAsyncSelect.error(selects, labels.error);
      });
    }
  });
});
