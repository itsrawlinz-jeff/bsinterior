
$(function () {
    "use strict"
    let get_csrf_hash = $(".get_csrf_hash").val();
    let base_url = $("#base_url_").val();
    let user_id = $("#user_id_").val() || "0";
    let company_id = $("#company_id_").val() || "0";
    let outlet_id = $("#outlet_id_").val() || "0";
    let filterStorageKey = "offpos_quotation_filters_" + company_id + "_" + outlet_id + "_" + user_id;


    let copy_db = $('#copy_db_exp').val();
    let print_db = $('#print_db_exp').val();
    let excel_db = $('#excel_db_exp').val();
    let csv_db = $('#csv_db_exp').val();
    let pdf_db = $('#pdf_db_exp').val();

    function getFilterPayload() {
      return {
        filter_customer_id: $("#quotation_filter_customer").val() || "",
        filter_user_id: $("#quotation_filter_user").val() || "",
        filter_date_from: $("#quotation_filter_date_from").val() || "",
        filter_date_to: $("#quotation_filter_date_to").val() || ""
      };
    }

    function setFilterPayload(filters) {
      $("#quotation_filter_customer").val(filters.filter_customer_id || "").trigger("change");
      $("#quotation_filter_user").val(filters.filter_user_id || "").trigger("change");
      $("#quotation_filter_date_from").val(filters.filter_date_from || "");
      $("#quotation_filter_date_to").val(filters.filter_date_to || "");
    }

    function loadSavedFilters() {
      try {
        let raw = localStorage.getItem(filterStorageKey);
        if (!raw) {
          return null;
        }
        let parsed = JSON.parse(raw);
        return parsed && typeof parsed === "object" ? parsed : null;
      } catch (error) {
        return null;
      }
    }

    function saveFiltersToStorage() {
      localStorage.setItem(filterStorageKey, JSON.stringify(getFilterPayload()));
    }

    function clearFilterStorage() {
      localStorage.removeItem(filterStorageKey);
    }

    let savedFilters = loadSavedFilters();
    if (savedFilters) {
      setFilterPayload(savedFilters);
    }
  
    //get data using ajax datatable
    let quotationTable = $("#datatable").DataTable({
      processing: true,
      serverSide: true,
      ordering: true,
      paging: true,
      pageLength: 10, // Default number of records to display
      lengthMenu: [
        [10, 20, 50, 100, 1000, 2000, -1], // Add '-1' for "All" option
        [10, 20, 50, 100, 1000, 2000, "All"] // Label for the options
      ],
      responsive: true, // Enable responsiveness
      ajax: {
        url: base_url + "Quotation/getAjaxData",
        type: "POST",
        dataType: "json",
        data: function (d) {
          let filters = getFilterPayload();
          d.get_csrf_token_name = get_csrf_hash;
          d.filter_customer_id = filters.filter_customer_id;
          d.filter_user_id = filters.filter_user_id;
          d.filter_date_from = filters.filter_date_from;
          d.filter_date_to = filters.filter_date_to;
        },
      },
      columnDefs: [
        { orderable: true, targets: [ 4, 6, 7 ] }
      ],
  
      dom: '<"top-left-item col-sm-12 col-md-6"lf> <"top-right-item col-sm-12 col-md-6"B> t <"bottom-left-item col-sm-12 col-md-6 "i><"bottom-right-item col-sm-12 col-md-6 "p>',
      buttons: [{
        extend: "print",
        text: '<span style="display: flex; align-items-center; gap: 8px;"><iconify-icon icon="solar:printer-broken" width="16"></iconify-icon> '+print_db+'</span>',
        titleAttr: "print",
    },
    {
        extend: "copyHtml5",
        text: '<span style="display: flex; align-items-center; gap: 8px;"><iconify-icon icon="solar:copy-broken" width="16"></iconify-icon> '+copy_db+'</span>',
        titleAttr: "Copy",
    },
    {
        extend: "excelHtml5",
        text: '<span style="display: flex; align-items-center; gap: 8px;"><iconify-icon icon="icon-park-solid:excel" width="16"></iconify-icon> '+excel_db+'</span>',
        titleAttr: "Excel",
    },
    {
        extend: "csvHtml5",
        text: '<span style="display: flex; align-items-center; gap: 8px;"><iconify-icon icon="teenyicons:csv-outline" width="16"></iconify-icon> '+csv_db+'</span>',
        titleAttr: "CSV",
    },
    {
        extend: "pdfHtml5",
        text: '<span style="display: flex; align-items-center; gap: 8px;"><iconify-icon icon="teenyicons:pdf-outline" width="16"></iconify-icon> '+pdf_db+'</span>',
        titleAttr: "PDF",
    },

    
],
  
  
      language: {
        paginate: {
          previous: "Previous",
          next: "Next",
        }
      },
      initComplete: function() {
        $('#datatable [data-bs-toggle="tooltip"]').tooltip();
      },
    });

    $("#quotation_filter_apply").on("click", function() {
      quotationTable.ajax.reload();
    });

    $("#quotation_filter_reset").on("click", function() {
      setFilterPayload({
        filter_customer_id: "",
        filter_user_id: "",
        filter_date_from: "",
        filter_date_to: ""
      });
      clearFilterStorage();
      quotationTable.ajax.reload();
    });

    $("#quotation_filter_save").on("click", function() {
      saveFiltersToStorage();
      toastr.success("Quotation filters saved");
    });
  
  });
  
