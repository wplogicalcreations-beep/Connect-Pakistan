 var options = {
      chart: {
        type: 'line',
        height: 130,
        toolbar: {
          show: false
        },
        background: 'transparent'
      },
      series: [{
        name: 'Data',
        data: [10, 100, 30, 100]
      }],
      stroke: {
        curve: 'straight', // ✅ Straight line between points
        width: 3,
        colors: ['#000']   // Black line
      },
      markers: {
        size: 8,
        colors: ['#0B3D0B'],      // Fill color: dark green
        strokeColors: '#0B3D0B',  // Border color
        strokeWidth: 2
      },
      grid: {
        show: false
      },
      xaxis: {
        labels: { show: false },
        axisBorder: { show: false },
        axisTicks: { show: false }
      },
      yaxis: {
        show: false
      },
      tooltip: {
        enabled: false
      },
      dataLabels: {
        enabled: false
      }
    };

    var chart = new ApexCharts(document.querySelector("#chart-sm"), options);
    chart.render();

var monthlyData = data.monthlyCounts;
var leadsData = monthlyData.map(item => item.leads);
var matchmakingsData = monthlyData.map(item => item.matchmakings);
var meetingsData = monthlyData.map(item => item.meetings);

var options = {
  series: [
    { name: "Leads", data: leadsData },
    { name: "Matchmakings", data: matchmakingsData },
    { name: "Meetings", data: meetingsData },
  ],
  chart: {
    type: "line",
    height: 400,
    toolbar: { show: false },
    zoom: { enabled: false },
  },
  stroke: { curve: "smooth", width: 2 },
  markers: { size: 0 },
  colors: ["#0ED95D", "#0C5B2C", "#EB0D0D"],
  dataLabels: { enabled: false },
  xaxis: {
    categories: ["Jan","Feb","Mar","Apr","May","Jun","Jul","Aug","Sep","Oct","Nov","Dec"],
  },
  yaxis: { min: 0 },
  legend: { position: "bottom", horizontalAlign: "left", offsetX: 20, offsetY: 16 }
};

// Store chart instance globally for updates
window.monthlyChart = new ApexCharts(document.querySelector("#monthly-trans-bars"), options);
window.monthlyChart.render();

// Function to update monthly chart with new data
function updateMonthlyChart(monthlyCounts) {
    var leadsData = monthlyCounts.map(item => item.leads);
    var matchmakingsData = monthlyCounts.map(item => item.matchmakings);
    var meetingsData = monthlyCounts.map(item => item.meetings);

    // Update chart data
    window.monthlyChart.updateSeries([
        { name: "Leads", data: leadsData },
        { name: "Matchmakings", data: matchmakingsData },
        { name: "Meetings", data: meetingsData },
    ]);
}

    $(document).ready(function () {
      // Trigger search when either date input changes
      $('#from, #to').on('change keyup', function () {
          let from = $('#from').val();
          let to = $('#to').val();
          let url = toSameOriginUrl(window.location.href);
          if (!url) return;

          $.ajax({
              url: url,
              type: 'GET',
              data: { from: from, to: to },
              success: function (response) {
                  if (response.success) {
                      // update table rows
                      $("#leadsTable").html(response.html); // NOSONAR - server-rendered Blade partial; data is escaped server-side

                      // update pagination with new info
                      $(".pagination-container").replaceWith(response.pagination); // NOSONAR - server-rendered Blade partial; data is escaped server-side
                  }
              },
              error: function (xhr) {
                  console.error(xhr.responseText);
              }
          });
      });

      // Handle year selector change for monthly counts
      $('#yearSelector').on('change', function () {
          let year = $(this).val();
          let url = toSameOriginUrl(window.location.href);
          if (!url) return;
          
          // Get current URL parameters
          let urlObj = new URL(url);
          urlObj.searchParams.set('year', year);
          
          $.ajax({
              url: urlObj.toString(),
              type: 'GET',
              data: { year: year },
              success: function (response) {
                  // If response contains monthlyCounts, update the chart
                  if (response.monthlyCounts) {
                      updateMonthlyChart(response.monthlyCounts);
                  } else {
                      // If it's a full page response, reload the page
                      const redirectUrl = toSameOriginUrl(urlObj.toString());
                      if (redirectUrl) {
                          window.location.href = redirectUrl;
                      }
                  }
              },
              error: function (xhr) {
                  console.error(xhr.responseText);
              }
          });
      });
  });

    // Sorting link click handle
    $(document).on("click", ".sortable", function (e) {
        e.preventDefault();
        let sortBy = $(this).data("sort");
        let currentOrder = $(this).data("order") || "desc";
        let newOrder = currentOrder === "desc" ? "asc" : "desc";
        let perPage = $("select[name='per_page']").val() || 10;
        let url = toSameOriginUrl(window.location.href);
        if (!url) return;
        
        // Get current filters
        const from = $('#from').val();
        const to = $('#to').val();

        // set data attribute
        $(this).data("order", newOrder);

        // waiting for sorting
        $("#waiting-for-sorting").show();

        let ajaxData = {
            sort_by: sortBy,
            sort_order: newOrder,
            per_page: perPage,
            action_items: '1' // Always include for action items table sorting
        };

        // Include date filters if they exist
        if (from) ajaxData.from = from;
        if (to) ajaxData.to = to;

        $.ajax({
            url: url,
            type: "GET",
            data: ajaxData,
            success: function (response) {
                
                if (response.success) {
                    $("#leadsTable").html(response.html); // NOSONAR - server-rendered Blade partial; data is escaped server-side
                    
                    // Update pagination if provided
                    if (response.pagination) {
                        $(".pagination-container").replaceWith(response.pagination); // NOSONAR - server-rendered Blade partial; data is escaped server-side
                    }
                }

                // waiting for sorting
                $("#waiting-for-sorting").hide();
            },
                error: function () {
                    // waiting for sorting
                    $("#waiting-for-sorting").hide();
            }
        });
    });


    // Pagination link click handle
    $(document).on("click", ".pagination a", function (e) {
        e.preventDefault();
        let url = toSameOriginUrl($(this).attr("href"));
        if (!url) return;
        
        // Get current filters to determine if we're on action items
        const from = $('#from').val();
        const to = $('#to').val();
        
        // Check if we're in the action items section (has "Action Items" heading)
        const isActionItemsSection = $('h3:contains("Action Items")').length > 0;
        
        // If we're on action items section or have date filters, add action_items parameter
        if (from || to || isActionItemsSection) {
            // Parse the URL and add action_items parameter
            const urlObj = new URL(url);
            urlObj.searchParams.set('action_items', '1');
            
            // Include date filters if they exist
            if (from) urlObj.searchParams.set('from', from);
            if (to) urlObj.searchParams.set('to', to);
            
            url = urlObj.toString();
        }

        $.ajax({
            url: url,
            type: "GET",
            beforeSend: function () {
                $("#table-container").addClass("loading");
            },
            success: function (response) {
                if (response.success) {
                    // update table rows
                    $("#leadsTable").html(response.html); // NOSONAR - server-rendered Blade partial; data is escaped server-side

                    // update pagination component
                    $(".pagination-container").replaceWith(response.pagination); // NOSONAR - server-rendered Blade partial; data is escaped server-side

                }
            },
            complete: function () {
                $("#table-container").removeClass("loading");
            },
            error: function () {
                alert("Pagination fetch error!");
            }
        });
    });

$(document).on('change', '.form-select', function() {
    let perPage = $(this).val();
    let url = window.location.origin + window.location.pathname + '?per_page=' + perPage;
    fetchLeads(url);
});

function fetchLeads(url) {
    $.ajax({
        url: url,
        type: 'GET',
        success: function(response) {
            $('#leadsTable').html($(response).find('#leadsTable').html());
            $('.pagination').html($(response).find('.pagination').html());
        },
        error: function() {
            // alert('Failed to load data');
        }
    });
}