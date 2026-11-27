// AJAX for the recipe page: star rating and favorite toggle.
// Uses fetch() with JSON; the CSRF token goes in the X-CSRF-TOKEN header.
(function () {
    'use strict';

    var tokenMeta = document.querySelector('meta[name="csrf-token"]');
    var csrfToken = tokenMeta ? tokenMeta.getAttribute('content') : '';
    var feedback = document.getElementById('ajax-feedback');
    var feedbackTimer = null;

    // Shows a green (success) or red (error) message. textContent is used on
    // purpose, so the text can never be interpreted as HTML.
    function showFeedback(type, message) {
        if (!feedback) {
            return;
        }
        feedback.textContent = message;
        feedback.classList.remove('d-none', 'alert-success', 'alert-danger');
        feedback.classList.add(type === 'success' ? 'alert-success' : 'alert-danger');

        clearTimeout(feedbackTimer);
        feedbackTimer = setTimeout(function () {
            feedback.classList.add('d-none');
        }, 4000);
    }

    // POSTs JSON and always resolves with { ok, status, body },
    // so callers can handle 200 / 401 / 403 / 419 / 422 in one place.
    function postJson(url, data) {
        return fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(data || {})
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (body) {
                return { ok: response.ok, status: response.status, body: body };
            });
        });
    }

    // Turns an error response into a message for the user.
    function errorText(result, forbiddenMessage) {
        switch (result.status) {
            case 401:
                return 'Please log in to do that.';
            case 403:
                return forbiddenMessage;
            case 419:
                return 'Your session has expired. Please reload the page and try again.';
            case 422:
                if (result.body && result.body.errors) {
                    var firstField = Object.keys(result.body.errors)[0];
                    return result.body.errors[firstField][0];
                }
                return 'The submitted data is invalid.';
            default:
                return 'Something went wrong. Please try again.';
        }
    }

    var NETWORK_ERROR = 'Network error. Check your connection and try again.';

    // ---- Star rating ---------------------------------------------------------
    function initRating() {
        var widget = document.getElementById('rating-widget');
        if (!widget) {
            return;
        }

        var buttons = widget.querySelectorAll('.star-btn');
        var summary = document.getElementById('rating-summary');
        var userText = document.getElementById('user-rating-text');
        var userScore = parseInt(widget.dataset.userScore, 10) || 0;
        var busy = false;

        // Colors the first n stars gold.
        function paint(n) {
            buttons.forEach(function (button) {
                button.classList.toggle('active', parseInt(button.dataset.score, 10) <= n);
            });
        }

        function summaryText(average, count) {
            if (count < 1) {
                return 'No ratings yet';
            }
            return '\u2605 ' + Number(average).toFixed(1) + ' / 5 (' + count + (count === 1 ? ' rating' : ' ratings') + ')';
        }

        paint(userScore);

        buttons.forEach(function (button) {
            var score = parseInt(button.dataset.score, 10);

            button.addEventListener('mouseenter', function () { paint(score); });
            button.addEventListener('focus', function () { paint(score); });

            button.addEventListener('click', function () {
                if (busy) {
                    return; // ignore double clicks while a request is running
                }
                busy = true;

                postJson(widget.dataset.url, { score: score })
                    .then(function (result) {
                        if (result.ok) {
                            userScore = result.body.score;
                            paint(userScore);
                            summary.textContent = summaryText(result.body.average, result.body.count);
                            userText.textContent = 'Your rating: ' + userScore + ' / 5';
                            showFeedback('success', result.body.message);
                        } else {
                            paint(userScore);
                            showFeedback('error', errorText(result, 'You cannot rate your own recipe.'));
                        }
                    })
                    .catch(function () {
                        paint(userScore);
                        showFeedback('error', NETWORK_ERROR);
                    })
                    .finally(function () {
                        busy = false;
                    });
            });
        });

        widget.addEventListener('mouseleave', function () { paint(userScore); });
        widget.addEventListener('focusout', function () { paint(userScore); });
    }

    // ---- Favorite toggle -------------------------------------------------------
    function initFavorite() {
        var button = document.getElementById('favorite-btn');
        if (!button) {
            return;
        }

        var icon = document.getElementById('favorite-icon');
        var count = document.getElementById('favorite-count');
        var busy = false;

        function render(favorited, total) {
            icon.textContent = favorited ? '\u2665' : '\u2661'; // filled / empty heart
            count.textContent = String(total);
            button.classList.toggle('btn-danger', favorited);
            button.classList.toggle('btn-outline-danger', !favorited);
            button.setAttribute('aria-pressed', favorited ? 'true' : 'false');
            button.dataset.favorited = favorited ? '1' : '0';
        }

        button.addEventListener('click', function () {
            if (busy) {
                return;
            }
            busy = true;
            button.disabled = true;

            postJson(button.dataset.url, {})
                .then(function (result) {
                    if (result.ok) {
                        render(result.body.favorited, result.body.count);
                        showFeedback('success', result.body.message);
                    } else {
                        showFeedback('error', errorText(result, 'You are not allowed to do that.'));
                    }
                })
                .catch(function () {
                    showFeedback('error', NETWORK_ERROR);
                })
                .finally(function () {
                    busy = false;
                    button.disabled = false;
                });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initRating();
        initFavorite();
    });
})();