(function (window, $) {
    'use strict';

    var THEME_KEY = 'oghire_theme';

    function applyTheme(theme) {
        if (theme === 'dark' || theme === 'light') {
            document.documentElement.setAttribute('data-theme', theme);
        } else {
            document.documentElement.removeAttribute('data-theme');
        }
        var $btn = $('[data-act="toggle-theme"]');
        if ($btn.length) {
            var current = document.documentElement.getAttribute('data-theme') || 'system';
            $btn.text('Theme: ' + current.charAt(0).toUpperCase() + current.slice(1));
        }
    }

    function initTheme() {
        var saved = null;
        try {
            saved = window.localStorage.getItem(THEME_KEY);
        } catch (e) {
            saved = null;
        }
        applyTheme(saved);
    }

    function setMenuOpen(open) {
        $('body').toggleClass('menu', Boolean(open));
        $('.burger').attr('aria-expanded', String(Boolean(open)));
    }

    function computeInitials(label) {
        var parts = String(label || '').trim().split(/[\s._-]+/).filter(Boolean);
        if (!parts.length) return '';
        if (parts.length >= 2) return (parts[0].charAt(0) + parts[1].charAt(0)).toUpperCase();
        return parts[0].slice(0, 2).toUpperCase();
    }

    function setAccountMenuOpen(open) {
        var $toggle = $('#sidebar-account-toggle');
        var $menu = $('#sidebar-account-menu');
        if (!$toggle.length || !$menu.length) return;
        var isOpen = Boolean(open);
        $toggle.attr('aria-expanded', String(isOpen));
        $menu.prop('hidden', !isOpen);
    }

    function syncAuthUI(user) {
        var useMock = Boolean(window.OGHireConfig && window.OGHireConfig.useMock);
        var activeUser = user !== undefined ? user : (window.OGHireConfig ? window.OGHireConfig.user : null);
        var $account = $('#sidebar-account');
        var $signin = $('#sidebar-signin');

        if (!useMock && activeUser && (activeUser.username || activeUser.name)) {
            var displayLabel = activeUser.name || activeUser.username;
            var subText = [activeUser.name, activeUser.role].filter(Boolean).join(' · ');
            $('#sidebar-account-avatar').text(computeInitials(displayLabel));
            $('#sidebar-account-username').text(activeUser.username || activeUser.name);
            $('#sidebar-account-sub').text(subText);
            $account.prop('hidden', false);
            $signin.prop('hidden', true);
        } else {
            setAccountMenuOpen(false);
            $account.prop('hidden', true);
            $signin.prop('hidden', false);
        }
    }

    window.OGHire = window.OGHire || {};
    window.OGHire.syncAuthUI = syncAuthUI;

    function syncPersonaUI() {
        if (!window.OGHire || !window.OGHire.capabilities) return;
        var caps = window.OGHire.capabilities;
        var $select = $('#mock-persona-select');
        if ($select.length) {
            $select.val(caps.getActivePersonaKey());
        }
        caps.applyVisibility(document);
    }

    $(function () {
        initTheme();
        syncPersonaUI();
        syncAuthUI();

        $(document).on('click', '[data-act="menu"]', function () {
            setMenuOpen(!$('body').hasClass('menu'));
        });

        $(document).on('click', '#sidebar-account-toggle', function (e) {
            e.stopPropagation();
            var expanded = $(this).attr('aria-expanded') === 'true';
            setAccountMenuOpen(!expanded);
            if (!expanded) {
                $('#sidebar-account-menu .side-account__item').first().trigger('focus');
            }
        });

        $(document).on('keydown', '#sidebar-account', function (e) {
            var $items = $('#sidebar-account-menu .side-account__item');
            if (!$items.length || $('#sidebar-account-menu').prop('hidden')) return;
            var idx = $items.index(document.activeElement);
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                $items.eq((idx + 1) % $items.length).trigger('focus');
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                $items.eq((idx - 1 + $items.length) % $items.length).trigger('focus');
            } else if (e.key === 'Escape') {
                e.preventDefault();
                setAccountMenuOpen(false);
                $('#sidebar-account-toggle').trigger('focus');
            }
        });

        $(document).on('click', function (e) {
            if (!$(e.target).closest('#sidebar-account').length) {
                setAccountMenuOpen(false);
            }
        });

        $(document).on('click', '[data-act="sidebar-logout"]', function () {
            var $btn = $(this);
            $btn.prop('disabled', true);
            window.OGHireServices.logout().then(function () {
                if (window.OGHireConfig) {
                    window.OGHireConfig.user = null;
                }
                syncAuthUI(null);
                window.OGHire.toast('Signed out.', 'info');
                window.location.href = '/login';
            }).catch(function () {
                if (window.OGHireConfig) {
                    window.OGHireConfig.user = null;
                }
                syncAuthUI(null);
                window.location.href = '/login';
            });
        });

        $(document).on('click', '[data-act="toggle-theme"]', function () {
            var current = document.documentElement.getAttribute('data-theme');
            var next = current === 'dark' ? 'light' : current === 'light' ? 'system' : 'dark';
            try {
                if (next === 'system') window.localStorage.removeItem(THEME_KEY);
                else window.localStorage.setItem(THEME_KEY, next);
            } catch (e) {
                // ignore storage errors
            }
            applyTheme(next);
        });

        $(document).on('change', '#mock-persona-select', function () {
            var key = $(this).val();
            window.OGHire.capabilities.setActivePersonaKey(key);
            syncPersonaUI();
            var user = window.OGHire.capabilities.getCurrentUser();
            window.OGHire.toast('Switched mock persona to ' + user.name + ' (' + user.role + ').', 'info');
            $(document).trigger('oghire:persona-changed', [user]);
        });

        $(document).on('click', '[data-modal-close]', function () {
            var target = $(this).attr('data-modal-close');
            if (target) $(target).prop('hidden', true);
            else $(this).closest('.modal-backdrop').prop('hidden', true);
        });

        $(document).on('keydown', function (e) {
            if (e.key === 'Escape') {
                setMenuOpen(false);
                $('.modal-backdrop:not([hidden])').prop('hidden', true);
            }
        });
    });
})(window, jQuery);
