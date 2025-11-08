jQuery(document).ready(function($) {
    'use strict';
    
    // Milestone dynamic addition
    let milestoneCount = 3;
    
    $('#add-milestone').on('click', function(e) {
        e.preventDefault();
        
        const newMilestone = `
            <div class="milestone-row" style="margin-bottom: 15px; padding: 15px; background: #f9f9f9; border-radius: 5px;">
                <label>Points Required: 
                    <input type="number" name="milestones[${milestoneCount}][points]" required style="width: 100px;">
                </label>
                <label style="margin-left: 20px;">Description: 
                    <input type="text" name="milestones[${milestoneCount}][description]" required style="width: 300px;">
                </label>
                <button type="button" class="button remove-milestone" style="margin-left: 10px;">Remove</button>
            </div>
        `;
        
        $('#milestones-container').append(newMilestone);
        milestoneCount++;
    });
    
    // Remove milestone
    $(document).on('click', '.remove-milestone', function(e) {
        e.preventDefault();
        $(this).closest('.milestone-row').fadeOut(300, function() {
            $(this).remove();
        });
    });
    
    // Conversion rate calculator
    $('#points_to_currency_rate, #total_pool_amount').on('input', function() {
        const rate = parseFloat($('#points_to_currency_rate').val()) || 0;
        const amount = parseFloat($('#total_pool_amount').val()) || 0;
        
        if (rate > 0 && amount > 0) {
            const totalPoints = Math.floor(amount / rate);
            const info = `<p class="description" style="color: #2271b1; font-weight: bold;">
                This pool can support up to ${totalPoints.toLocaleString()} points in total.
            </p>`;
            
            $('#total_pool_amount').next('.description').remove();
            $('#total_pool_amount').after(info);
        }
    });
    
    // Form validation
    $('#sbh-pool-form').on('submit', function(e) {
        const funders = $('#funder_id').val();
        const course = $('#course_id').val();
        const rate = parseFloat($('#points_to_currency_rate').val());
        const amount = parseFloat($('#total_pool_amount').val());
        
        if (!funders || !course) {
            e.preventDefault();
            alert('Please select both a funder and a course.');
            return false;
        }
        
        if (rate <= 0) {
            e.preventDefault();
            alert('Conversion rate must be greater than 0.');
            return false;
        }
        
        if (amount <= 0) {
            e.preventDefault();
            alert('Total pool amount must be greater than 0.');
            return false;
        }
        
        // Check milestones
        let valid = true;
        let lastPoints = 0;
        
        $('.milestone-row').each(function() {
            const points = parseInt($(this).find('input[type="number"]').val());
            const description = $(this).find('input[type="text"]').val();
            
            if (!points || points <= 0) {
                valid = false;
                alert('All milestone points must be greater than 0.');
                return false;
            }
            
            if (points <= lastPoints) {
                valid = false;
                alert('Milestone points must be in ascending order.');
                return false;
            }
            
            if (!description || description.trim() === '') {
                valid = false;
                alert('All milestones must have a description.');
                return false;
            }
            
            lastPoints = points;
        });
        
        if (!valid) {
            e.preventDefault();
            return false;
        }
    });
    
    // AJAX point conversion (for future use)
    $('.sbh-convert-points').on('click', function(e) {
        e.preventDefault();
        
        const button = $(this);
        const poolId = button.data('pool-id');
        const points = button.data('points');
        
        if (!confirm(`Convert ${points} points to money?`)) {
            return;
        }
        
        button.prop('disabled', true).text('Processing...');
        
        $.ajax({
            url: sbhAdmin.ajaxUrl,
            method: 'POST',
            data: {
                action: 'sbh_convert_points',
                nonce: sbhAdmin.nonce,
                pool_id: poolId,
                points: points
            },
            success: function(response) {
                if (response.success) {
                    alert(response.data.message);
                    location.reload();
                } else {
                    alert('Error: ' + response.data.message);
                    button.prop('disabled', false).text('Convert Points');
                }
            },
            error: function() {
                alert('An error occurred. Please try again.');
                button.prop('disabled', false).text('Convert Points');
            }
        });
    });
    
    // Tooltip initialization
    $('[data-tooltip]').on('mouseenter', function() {
        const tooltip = $(this).data('tooltip');
        const tooltipEl = $('<div class="sbh-tooltip">' + tooltip + '</div>');
        
        $('body').append(tooltipEl);
        
        const offset = $(this).offset();
        tooltipEl.css({
            top: offset.top - tooltipEl.outerHeight() - 5,
            left: offset.left + ($(this).outerWidth() / 2) - (tooltipEl.outerWidth() / 2)
        });
    }).on('mouseleave', function() {
        $('.sbh-tooltip').remove();
    });
    
    // Auto-save settings indicator
    let saveTimeout;
    $('.form-table input, .form-table select, .form-table textarea').on('change', function() {
        clearTimeout(saveTimeout);
        
        const indicator = $('<span class="sbh-save-indicator" style="color: #856404; margin-left: 10px;">Unsaved changes</span>');
        $('.submit').prepend(indicator);
        
        saveTimeout = setTimeout(function() {
            $('.sbh-save-indicator').fadeOut(300, function() {
                $(this).remove();
            });
        }, 5000);
    });
    
    // Confirmation for critical actions
    $('form[action*="delete"], .delete-action').on('submit click', function(e) {
        if (!confirm('Are you sure? This action cannot be undone.')) {
            e.preventDefault();
            return false;
        }
    });
    
    // Table row highlighting
    $('.wp-list-table tbody tr').on('mouseenter', function() {
        $(this).css('background-color', '#f6f7f7');
    }).on('mouseleave', function() {
        $(this).css('background-color', '');
    });
    
    // Search/filter functionality
    $('#sbh-transaction-search').on('input', function() {
        const searchTerm = $(this).val().toLowerCase();
        
        $('.wp-list-table tbody tr').each(function() {
            const text = $(this).text().toLowerCase();
            if (text.indexOf(searchTerm) > -1) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    });
    
    // Copy to clipboard functionality
    $('.sbh-copy-button').on('click', function(e) {
        e.preventDefault();
        
        const textToCopy = $(this).data('copy-text');
        const tempInput = $('<input>');
        
        $('body').append(tempInput);
        tempInput.val(textToCopy).select();
        document.execCommand('copy');
        tempInput.remove();
        
        const originalText = $(this).text();
        $(this).text('Copied!').css('color', '#28a745');
        
        setTimeout(() => {
            $(this).text(originalText).css('color', '');
        }, 2000);
    });
});