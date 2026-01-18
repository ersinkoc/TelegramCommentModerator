jQuery(document).ready(function($) {
    'use strict';

    var tcmAdmin = {
        init: function() {
            this.toggleTokenVisibility();
            this.addModeratorField();
            this.removeModeratorField();
            this.testConnection();
            this.setupFilters();
        },

        toggleTokenVisibility: function() {
            $('#tcm_toggle_token').on('click', function() {
                var $input = $('#tcm_bot_token');
                var $button = $(this);

                if ($input.attr('type') === 'password') {
                    $input.attr('type', 'text');
                    $button.text('Hide');
                } else {
                    $input.attr('type', 'password');
                    $button.text('Show');
                }
            });
        },

        addModeratorField: function() {
            $('#tcm_add_moderator').on('click', function() {
                var $newField = $('<div class="moderator-item"></div>');
                $newField.html(
                    '<input type="text" name="tcm_moderators[]" value="" class="regular-text" placeholder="Enter Chat ID" /> ' +
                    '<button type="button" class="button remove-moderator">Remove</button>'
                );
                $('#tcm_moderators_list').append($newField);
            });
        },

        removeModeratorField: function() {
            $(document).on('click', '.remove-moderator', function() {
                $(this).closest('.moderator-item').remove();
            });
        },

        testConnection: function() {
            $('button[name="tcm_test_connection"]').on('click', function(e) {
                e.preventDefault();
                var $button = $(this);
                var token = $('#tcm_bot_token').val();

                if (token === '***SAVED***') {
                    alert('Please enter a new token to test.');
                    return;
                }

                $button.prop('disabled', true).text('Testing...');

                $.ajax({
                    url: tcm_vars.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'tcm_test_connection',
                        nonce: tcm_vars.nonce,
                        token: token
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Success! ' + response.data.bot_name + ' (@' + response.data.bot_username + ')');
                        } else {
                            alert('Error: ' + response.data.message);
                        }
                    },
                    error: function() {
                        alert('An error occurred during the request.');
                    },
                    complete: function() {
                        $button.prop('disabled', false).text('Test Connection');
                    }
                });
            });
        },

        setupFilters: function() {
            $('.tcm-filter-form').on('submit', function(e) {
                e.preventDefault();
                var action = $('#filter_action').val();
                var commentId = $('#filter_comment_id').val();
                var dateFrom = $('#filter_date_from').val();
                var dateTo = $('#filter_date_to').val();

                var url = new URL(window.location.href);
                url.searchParams.set('paged', '1');

                if (action) {
                    url.searchParams.set('action', action);
                } else {
                    url.searchParams.delete('action');
                }

                if (commentId) {
                    url.searchParams.set('comment_id', commentId);
                } else {
                    url.searchParams.delete('comment_id');
                }

                if (dateFrom) {
                    url.searchParams.set('date_from', dateFrom);
                } else {
                    url.searchParams.delete('date_from');
                }

                if (dateTo) {
                    url.searchParams.set('date_to', dateTo);
                } else {
                    url.searchParams.delete('date_to');
                }

                window.location.href = url.toString();
            });
        }
    };

    tcmAdmin.init();
});
