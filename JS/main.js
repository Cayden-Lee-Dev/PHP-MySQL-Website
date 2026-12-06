/* ==========================================================================
   EGL204 / EGL205 Web Development Project
   Client-Side JavaScript File (main.js)
   ========================================================================== */

$(document).ready(function() {
    
    // ── 1. MOBILE MENU TOGGLE ──
    // Opens and closes the mobile navigation menu when clicking the hamburger icon
    $('#menuToggle').on('click', function() {
        $(this).toggleClass('active');
        $('#navMenu').toggleClass('active');
    });

    // Close menu when user clicks outside the header container
    $(document).on('click', function(event) {
        if (!$(event.target).closest('.header').length) {
            $('#menuToggle').removeClass('active');
            $('#navMenu').removeClass('active');
        }
    });

    // ── 2. HOMEPAGE REGIONAL FILTER ──
    // Filters BBQ pits by region (North, South, East, West, Top)
    $('.filter-btn').on('click', function() {
        var filterRegion = $(this).attr('data-filter');
        
        // Highlight active filter button
        $('.filter-btn').removeClass('active');
        $(this).addClass('active');

        if (filterRegion === 'all') {
            // Display only top 3 default cards on homepage
            $('.pit-card').each(function() {
                var isDefault = $(this).attr('data-default') === 'true';
                if (isDefault) {
                    $(this).fadeIn(300);
                } else {
                    $(this).fadeOut(300);
                }
            });
        } else {
            // Show cards matching selected region
            $('.pit-card').each(function() {
                var cardRegion = $(this).attr('data-region');
                if (cardRegion === filterRegion) {
                    $(this).fadeIn(300);
                } else {
                    $(this).fadeOut(300);
                }
            });
        }
    });

    // ── 3. RESERVATION DETAILS ADDON CALCULATIONS ──
    // Recalculates total price dynamically when add-on checkboxes are selected
    function calculateTotal() {
        var basePrice = parseFloat($('#basePrice').val()) || 0;
        var total = basePrice;
        
        // Clear previous summary list
        $('#summaryAddonsList').empty();
        
        // Loop through each checked add-on checkbox
        $('.addon-calc:checked').each(function() {
            var addonCost = parseFloat($(this).attr('data-cost')) || 0;
            var addonLabel = $(this).siblings('.addon-label-text').text().split(' (+')[0];
            
            total += addonCost;
            
            // Build item row HTML
            var rowHtml = '<div class="summary-row addon-row-item">' +
                            '<span class="summary-label">' + addonLabel + '</span>' +
                            '<span class="summary-value">+$' + addonCost.toFixed(2) + '</span>' +
                          '</div>';
                          
            $('#summaryAddonsList').append(rowHtml);
        });
        
        // Update grand total display
        $('#summaryTotal').text('$' + total.toFixed(2));
    }

    // Listen to add-on checkbox changes
    $('.addon-calc').on('change', function() {
        calculateTotal();
    });

    // Run total price calculation on page load
    if ($('#basePrice').length > 0) {
        calculateTotal();
    }
});
