document.addEventListener('DOMContentLoaded', function () {
  var dataElement = document.getElementById('reportsData');
  if (!dataElement) return;

  var reportData;
  try {
    reportData = JSON.parse(dataElement.textContent || '{}');
  } catch (error) {
    console.error('Could not read the reports data.', error);
    return;
  }

  var colors = ['#148344', '#f28c28', '#2685d7', '#8e52bd', '#18a69a', '#d65757', '#b98925', '#5266bd'];
  var money = function (value) {
    return 'Rs. ' + Number(value || 0).toLocaleString('en-IN', { maximumFractionDigits: 2 });
  };
  var baseChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    animation: false,
    interaction: { intersect: false, mode: 'index' },
    plugins: {
      legend: { display: false },
      tooltip: {
        callbacks: {
          label: function (context) {
            var value = Number(context.parsed.y !== undefined ? context.parsed.y : context.parsed);
            return context.dataset.label + ': ' + (context.dataset.currency ? money(value) : value.toLocaleString('en-IN') + (context.dataset.unit ? ' ' + context.dataset.unit : ''));
          }
        }
      }
    },
    scales: {
      x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 12 } },
      y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(25, 55, 39, .08)' } }
    }
  };
  var makeLineDataset = function (label, values, color, options) {
    options = options || {};
    return {
      label: label,
      data: values,
      borderColor: color,
      backgroundColor: color,
      borderWidth: 2.5,
      pointRadius: 3,
      pointHoverRadius: 5,
      tension: .3,
      fill: options.fill || false,
      yAxisID: options.yAxisID || 'y',
      currency: options.currency || false,
      unit: options.unit || ''
    };
  };
  var createChart = function (canvasId, type, datasets, extraOptions) {
    var canvas = document.getElementById(canvasId);
    if (!canvas || !window.Chart) return null;
    var options = Object.assign({}, baseChartOptions, extraOptions || {});
    if (extraOptions && extraOptions.scales) {
      options.scales = Object.assign({}, baseChartOptions.scales, extraOptions.scales);
    }
    return new window.Chart(canvas, {
      type: type,
      data: { labels: reportData.charts.months, datasets: datasets },
      options: options
    });
  };

  var charts = {};
  if (window.Chart) {
    charts.purchaseSales = createChart('purchaseSalesChart', 'line', [
      makeLineDataset('Purchases', reportData.charts.finance.purchases, '#148344', { currency: true, fill: true }),
      makeLineDataset('Sales', reportData.charts.finance.sales, '#f28c28', { currency: true })
    ], {
      scales: {
        y: {
          beginAtZero: true,
          grid: { color: 'rgba(25, 55, 39, .08)' },
          ticks: { callback: function (value) { return 'Rs. ' + Number(value).toLocaleString('en-IN'); } }
        }
      }
    });

    var harvestUnit = document.getElementById('harvestChartUnit');
    charts.cropHarvest = createChart('cropHarvestChart', 'line', [], {
      scales: {
        y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Records' }, ticks: { precision: 0 } },
        y1: { beginAtZero: true, position: 'right', title: { display: true, text: 'Harvest quantity' }, grid: { drawOnChartArea: false } }
      }
    });
    var cropHarvestChart = charts.cropHarvest;
    var refreshHarvestChart = function () {
      if (!cropHarvestChart || !harvestUnit) return;
      var unit = harvestUnit.value;
      cropHarvestChart.data.datasets = [
        makeLineDataset('Crop registrations', reportData.charts.crops.registered, '#148344'),
        makeLineDataset('Harvest records', reportData.charts.crops.harvestRecords, '#8e52bd'),
        makeLineDataset('Harvested (' + unit + ')', reportData.charts.crops.harvestByUnit[unit] || [], '#f28c28', { yAxisID: 'y1', unit: unit, fill: true })
      ];
      cropHarvestChart.options.scales.y1.title.text = 'Harvest quantity (' + unit + ')';
      cropHarvestChart.update();
    };
    if (harvestUnit) {
      harvestUnit.addEventListener('change', refreshHarvestChart);
      refreshHarvestChart();
    }

    charts.irrigation = createChart('irrigationChart', 'bar', [
      {
        label: 'Irrigation logs',
        data: reportData.charts.irrigation.records,
        backgroundColor: 'rgba(38, 133, 215, .72)',
        borderColor: '#2685d7',
        borderWidth: 1,
        yAxisID: 'y'
      },
      makeLineDataset('Water used', reportData.charts.irrigation.waterLitres, '#18a69a', { yAxisID: 'y1', unit: 'L' })
    ], {
      scales: {
        y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Logs' }, ticks: { precision: 0 } },
        y1: { beginAtZero: true, position: 'right', title: { display: true, text: 'Water (L)' }, grid: { drawOnChartArea: false } }
      }
    });

    var fertilizerUnit = document.getElementById('fertilizerChartUnit');
    charts.fertilizer = createChart('fertilizerChart', 'line', [], {
      scales: { y: { beginAtZero: true, title: { display: true, text: 'Quantity applied' } } }
    });
    var fertilizerChart = charts.fertilizer;
    var refreshFertilizerChart = function () {
      if (!fertilizerChart || !fertilizerUnit) return;
      var unit = fertilizerUnit.value;
      var byType = reportData.charts.fertilizers.byUnit[unit] || {};
      var types = reportData.charts.fertilizers.types;
      fertilizerChart.data.datasets = types.length
        ? types.map(function (type, index) {
          return makeLineDataset(type, byType[type] || [], colors[index % colors.length]);
        })
        : [makeLineDataset('No fertilizer records', reportData.charts.months.map(function () { return 0; }), '#9aa8a0')];
      fertilizerChart.options.scales.y.title.text = 'Quantity (' + unit + ')';
      fertilizerChart.update();
    };
    if (fertilizerUnit) {
      fertilizerUnit.addEventListener('change', refreshFertilizerChart);
      refreshFertilizerChart();
    }
  } else {
    console.error('Chart.js did not load; report tables and summaries remain available.');
    document.querySelectorAll('.reports-chart-wrap').forEach(function (wrap) {
      var note = document.createElement('p');
      note.className = 'reports-chart-fallback';
      note.textContent = 'Charts could not load. Check your internet connection and reload this page.';
      wrap.appendChild(note);
    });
  }

  var detail = document.getElementById('reportDetails');
  var expandButton = document.getElementById('reportExpandButton');
  var tabButtons = Array.prototype.slice.call(document.querySelectorAll('[data-report-tab]'));
  var reportPanels = Array.prototype.slice.call(document.querySelectorAll('[data-report-panel]'));
  var searchInput = document.getElementById('reportTableSearch');
  var countLabel = document.getElementById('reportTableCount');
  var pageNumber = document.getElementById('reportPageNumber');
  var previousButton = document.getElementById('reportPreviousPage');
  var nextButton = document.getElementById('reportNextPage');
  var activeTab = tabButtons.find(function (button) { return button.getAttribute('aria-selected') === 'true'; });
  var activeTabKey = activeTab ? activeTab.getAttribute('data-report-tab') : 'crops';
  var currentPage = 1;
  var pageSize = 5;
  tabButtons.forEach(function (button) {
    button.tabIndex = button.getAttribute('aria-selected') === 'true' ? 0 : -1;
  });

  var updateTable = function () {
    var panel = document.querySelector('[data-report-panel="' + activeTabKey + '"]');
    var table = panel && panel.querySelector('[data-report-table]');
    if (!table) return;
    var query = (searchInput ? searchInput.value : '').trim().toLocaleLowerCase();
    var rows = Array.prototype.slice.call(table.querySelectorAll('[data-report-row]'));
    var matches = rows.filter(function (row) {
      return !query || row.textContent.toLocaleLowerCase().indexOf(query) !== -1;
    });
    var pages = Math.max(1, Math.ceil(matches.length / pageSize));
    currentPage = Math.min(currentPage, pages);
    rows.forEach(function (row) { row.hidden = true; });
    matches.slice((currentPage - 1) * pageSize, currentPage * pageSize).forEach(function (row) { row.hidden = false; });
    var empty = table.querySelector('[data-empty-row]');
    if (empty) {
      empty.hidden = matches.length > 0;
      if (matches.length === 0) {
        empty.querySelector('td').textContent = query
          ? 'No records match this search.'
          : 'No records are available for this period.';
      }
    }
    var start = matches.length ? (currentPage - 1) * pageSize + 1 : 0;
    var end = Math.min(currentPage * pageSize, matches.length);
    if (countLabel) countLabel.textContent = 'Showing ' + start + ' to ' + end + ' of ' + matches.length + ' entries';
    if (pageNumber) pageNumber.textContent = String(currentPage);
    if (previousButton) previousButton.disabled = currentPage <= 1;
    if (nextButton) nextButton.disabled = currentPage >= pages;
  };

  var selectTab = function (key) {
    activeTabKey = key;
    tabButtons.forEach(function (button) {
      var selected = button.getAttribute('data-report-tab') === key;
      button.classList.toggle('active', selected);
      button.setAttribute('aria-selected', selected ? 'true' : 'false');
      button.tabIndex = selected ? 0 : -1;
    });
    reportPanels.forEach(function (panel) {
      panel.hidden = panel.getAttribute('data-report-panel') !== key;
    });
    var selectedButton = document.querySelector('[data-report-tab="' + key + '"]');
    if (searchInput && selectedButton) {
      var label = selectedButton.textContent.trim();
      searchInput.placeholder = 'Search ' + label + ' records...';
      searchInput.setAttribute('aria-label', 'Search ' + label + ' records');
    }
    var hiddenTab = document.getElementById('reportActiveTab');
    if (hiddenTab) hiddenTab.value = key;
    currentPage = 1;
    updateTable();
  };

  tabButtons.forEach(function (button, index) {
    button.addEventListener('click', function () {
      selectTab(button.getAttribute('data-report-tab'));
    });
    button.addEventListener('keydown', function (event) {
      if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
      event.preventDefault();
      var direction = event.key === 'ArrowRight' ? 1 : -1;
      var next = (index + direction + tabButtons.length) % tabButtons.length;
      tabButtons[next].focus();
      tabButtons[next].click();
    });
  });
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      currentPage = 1;
      updateTable();
    });
  }
  if (previousButton) {
    previousButton.addEventListener('click', function () {
      currentPage = Math.max(1, currentPage - 1);
      updateTable();
    });
  }
  if (nextButton) {
    nextButton.addEventListener('click', function () {
      currentPage += 1;
      updateTable();
    });
  }
  updateTable();

  var setFullscreen = function (enabled) {
    if (!detail || !expandButton) return;
    detail.classList.toggle('is-fullscreen', enabled);
    detail.setAttribute('aria-modal', enabled ? 'true' : 'false');
    document.body.classList.toggle('reports-dialog-open', enabled);
    expandButton.setAttribute('aria-expanded', enabled ? 'true' : 'false');
    var fullscreenFlag = document.getElementById('reportFullscreenFlag');
    if (fullscreenFlag) fullscreenFlag.value = enabled ? '1' : '0';
    var reportUrl = new URL(window.location.href);
    if (enabled) reportUrl.searchParams.set('fullscreen', '1');
    else reportUrl.searchParams.delete('fullscreen');
    window.history.replaceState(null, '', reportUrl.toString());
    expandButton.innerHTML = enabled
      ? '<i class="bi bi-fullscreen-exit" aria-hidden="true"></i><span>Exit Full Screen</span>'
      : '<i class="bi bi-arrows-fullscreen" aria-hidden="true"></i><span>Full Screen</span>';
    if (enabled) {
      detail.setAttribute('role', 'dialog');
      detail.setAttribute('aria-label', 'Full screen detailed activity report');
      if (searchInput) searchInput.focus();
    } else {
      detail.removeAttribute('role');
      detail.removeAttribute('aria-label');
      expandButton.focus();
    }
  };
  if (expandButton) {
    expandButton.addEventListener('click', function () {
      setFullscreen(expandButton.getAttribute('aria-expanded') !== 'true');
    });
  }
  if (document.getElementById('reportFullscreenFlag') && document.getElementById('reportFullscreenFlag').value === '1') {
    setFullscreen(true);
  }
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && detail && detail.classList.contains('is-fullscreen')) {
      setFullscreen(false);
    }
  });

  var periodForm = document.getElementById('reportPeriodForm');
  var periodSelect = document.getElementById('reportPeriod');
  var customDates = document.getElementById('reportCustomDates');
  var fromInput = document.getElementById('reportDateFrom');
  var toInput = document.getElementById('reportDateTo');
  var toggleCustomDates = function () {
    if (!periodSelect || !customDates) return;
    var custom = periodSelect.value === 'custom';
    customDates.hidden = !custom;
    if (fromInput) {
      fromInput.required = custom;
      if (custom) fromInput.name = 'date_from';
      else fromInput.removeAttribute('name');
    }
    if (toInput) {
      toInput.required = custom;
      if (custom) toInput.name = 'date_to';
      else toInput.removeAttribute('name');
    }
  };
  if (periodSelect) {
    periodSelect.addEventListener('change', function () {
      toggleCustomDates();
      if (periodSelect.value !== 'custom' && periodForm) {
        if (fromInput) fromInput.value = '';
        if (toInput) toInput.value = '';
        periodForm.submit();
      }
    });
    toggleCustomDates();
  }

  var applyDetailDates = document.getElementById('applyDetailDates');
  if (applyDetailDates && periodForm && periodSelect && fromInput && toInput) {
    applyDetailDates.addEventListener('click', function () {
      var detailFrom = document.getElementById('detailDateFrom').value;
      var detailTo = document.getElementById('detailDateTo').value;
      if ((detailFrom && !detailTo) || (!detailFrom && detailTo) || (detailFrom && detailTo && detailFrom > detailTo)) {
        window.alert('Enter both dates and make sure the start date is on or before the end date.');
        return;
      }
      periodSelect.value = detailFrom ? 'custom' : 'all';
      toggleCustomDates();
      fromInput.value = detailFrom;
      toInput.value = detailTo;
      var hiddenTab = document.getElementById('reportActiveTab');
      if (hiddenTab) hiddenTab.value = activeTabKey;
      periodForm.submit();
    });
  }

  document.querySelectorAll('[data-report-print]').forEach(function (printButton) {
    printButton.addEventListener('click', function () {
      if (Object.keys(charts).some(function (key) { return !charts[key]; })) {
        window.alert('Charts could not load, so the complete printable report is unavailable. Reload the page and try again.');
        return;
      }
      Object.keys(charts).forEach(function (key) {
        var chart = charts[key];
        if (!chart) return;
        var image = document.querySelector('[data-print-chart="' + chart.canvas.id + '"]');
        if (image) image.src = chart.toBase64Image('image/png', 1);
      });
      window.requestAnimationFrame(function () { window.print(); });
    });
  });

  document.querySelectorAll('[data-report-pdf]').forEach(function (pdfButton) {
    pdfButton.addEventListener('click', function () {
      var chartIds = ['purchaseSalesChart', 'cropHarvestChart', 'irrigationChart', 'fertilizerChart'];
      var chartsReady = window.Chart && chartIds.every(function (id) { return window.Chart.getChart(id); });
      if (!window.jspdf || !window.jspdf.jsPDF || !window.jspdf.jsPDF.API.autoTable || !chartsReady) {
        window.alert('The PDF or chart tools could not load. Check your internet connection and reload the Reports page.');
        return;
      }
      var JsPDF = window.jspdf.jsPDF;
      var doc = new JsPDF({ orientation: 'landscape', unit: 'mm', format: 'a4' });
      var width = doc.internal.pageSize.getWidth();
      var height = doc.internal.pageSize.getHeight();
      var margin = 14;
      var reportTitle = 'Farming Activity Report';

      var drawHeader = function (title, firstPage) {
        doc.setFillColor(16, 104, 57);
        doc.rect(0, 0, width, firstPage ? 32 : 22, 'F');
        doc.setTextColor(255, 255, 255);
        if (firstPage) {
          doc.setFont('helvetica', 'normal');
          doc.setFontSize(8);
          doc.text(reportData.applicationName, margin, 7);
          doc.setFont('helvetica', 'bold');
          doc.setFontSize(16);
          doc.text(reportTitle, margin, 17);
          doc.setFont('helvetica', 'normal');
          doc.setFontSize(9);
          doc.text('Farmer: ' + reportData.farmer + '   |   Period: ' + reportData.period, margin, 26);
          doc.text('Generated: ' + reportData.generatedAt, width - margin, 26, { align: 'right' });
        } else {
          doc.setFont('helvetica', 'bold');
          doc.setFontSize(13);
          doc.text(title, margin, 14);
          doc.setFont('helvetica', 'normal');
          doc.setFontSize(9);
          doc.text('Farmer: ' + reportData.farmer + '   |   ' + reportData.period, width - margin, 14, { align: 'right' });
        }
        doc.setTextColor(31, 45, 37);
      };

      drawHeader(reportTitle, true);
      doc.autoTable({
        startY: 36,
        head: [['Summary', 'Reported total', 'Details']],
        body: reportData.summary.map(function (item) { return [item.label, item.value, item.detail]; }),
        theme: 'grid',
        headStyles: { fillColor: [225, 243, 224], textColor: [28, 72, 43], fontStyle: 'bold' },
        styles: { font: 'helvetica', fontSize: 9, cellPadding: 3 },
        margin: { left: margin, right: margin }
      });
      doc.setFontSize(8);
      doc.setTextColor(80, 90, 83);
      doc.text('Expected crop production is not stored; the crop chart shows registrations and recorded harvest output.', margin, doc.lastAutoTable.finalY + 7);

      doc.addPage('a4', 'landscape');
      drawHeader('Charts and trends', false);
      var chartLayout = [
        ['purchaseSalesChart', margin, 28],
        ['cropHarvestChart', width / 2 + 2, 28],
        ['irrigationChart', margin, 111],
        ['fertilizerChart', width / 2 + 2, 111]
      ];
      chartLayout.forEach(function (item) {
        var chart = window.Chart && window.Chart.getChart(item[0]);
        if (!chart) return;
        var label = chart.canvas.closest('.reports-chart-card').querySelector('h3').textContent.trim();
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(9);
        doc.text(label, item[1], item[2]);
        doc.addImage(chart.toBase64Image('image/png', 1), 'PNG', item[1], item[2] + 3, width / 2 - margin - 4, 65);
      });

      var dateText = function (value) {
        if (!value) return '—';
        var parts = value.split('-');
        return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : value;
      };
      var quantityText = function (row) {
        return Number(row.quantity || 0).toLocaleString('en-IN', { maximumFractionDigits: 3 }) + ' ' + (row.unit || '');
      };
      var reportTables = [
        {
          key: 'crops',
          title: 'Crop Records',
          head: ['Crop Name', 'Type', 'Variety', 'Planting Date', 'Expected Harvest', 'Area (ha)', 'Status'],
          body: reportData.records.crops.map(function (row) {
            return [row.crop_name, row.crop_type, row.variety || '—', dateText(row.planting_date), dateText(row.expected_harvest_date), row.area === null ? '—' : row.area, row.status];
          })
        },
        {
          key: 'irrigation',
          title: 'Irrigation Records',
          head: ['Date', 'Crop / Field', 'Water (L)', 'Method', 'Status', 'Notes'],
          body: reportData.records.irrigation.map(function (row) {
            return [dateText(row.irrigation_date), row.crop_name, row.water_amount, row.irrigation_method, row.status, row.notes || '—'];
          })
        },
        {
          key: 'fertilizers',
          title: 'Fertilizer Records',
          head: ['Date', 'Crop', 'Fertilizer', 'Type', 'Quantity', 'Method'],
          body: reportData.records.fertilizers.map(function (row) {
            return [dateText(row.application_date), row.crop_name, row.fertilizer_name, row.fertilizer_type, quantityText(row), row.application_method || '—'];
          })
        },
        {
          key: 'harvest',
          title: 'Harvest Records',
          head: ['Date', 'Crop', 'Quantity', 'Quality', 'Notes'],
          body: reportData.records.harvest.map(function (row) {
            return [dateText(row.harvest_date), row.crop_name, quantityText(row), row.quality_grade, row.notes || '—'];
          })
        },
        {
          key: 'purchases',
          title: 'Purchase Records',
          head: ['Date', 'Product', 'Category', 'Quantity', 'Unit Price', 'Total Amount'],
          body: reportData.records.purchases.map(function (row) {
            return [dateText(row.purchase_date), row.product_name, row.category, quantityText(row), money(row.price_per_unit), money(row.total_amount)];
          })
        },
        {
          key: 'sales',
          title: 'Sales Records',
          head: ['Date', 'Product / Crop', 'Buyer', 'Quantity', 'Selling Price', 'Total Revenue'],
          body: reportData.records.sales.map(function (row) {
            return [dateText(row.sale_date), row.product_name, row.buyer_name || '—', quantityText(row), money(row.selling_price), money(row.total_revenue)];
          })
        }
      ];

      reportTables.forEach(function (table) {
        doc.addPage('a4', 'landscape');
        doc.autoTable({
          head: [table.head],
          body: table.body.length ? table.body : [['No records for this period.', ...table.head.slice(1).map(function () { return ''; })]],
          theme: 'grid',
          headStyles: { fillColor: [225, 243, 224], textColor: [28, 72, 43], fontStyle: 'bold' },
          styles: { font: 'helvetica', fontSize: 8, cellPadding: 2.2, overflow: 'linebreak' },
          margin: { top: 28, left: margin, right: margin, bottom: 14 },
          didDrawPage: function () { drawHeader(table.title, false); }
        });
      });

      var pages = doc.getNumberOfPages();
      for (var page = 1; page <= pages; page += 1) {
        doc.setPage(page);
        doc.setFont('helvetica', 'normal');
        doc.setFontSize(8);
        doc.setTextColor(90, 100, 92);
        doc.text('Generated ' + reportData.generatedAt, margin, height - 7);
        doc.text('Page ' + page + ' of ' + pages, width - margin, height - 7, { align: 'right' });
      }
      var now = new Date();
      var localDate = [now.getFullYear(), String(now.getMonth() + 1).padStart(2, '0'), String(now.getDate()).padStart(2, '0')].join('-');
      var filename = 'farming-report-' + localDate + '.pdf';
      doc.save(filename);
    });
  });
});
