define([
    'jquery'
], function ($) {
    'use strict';

    function readPhoto(storageKey) {
        try {
            return window.sessionStorage.getItem(storageKey);
        } catch (error) {
            return null;
        }
    }

    return function (config, element) {
        var photo = readPhoto(config.storageKey);

        if (photo && photo.indexOf('data:image/') === 0) {
            $(element).find('[data-role="visual-search-photo-image"]').attr('src', photo);
            $(element).addClass('visible');
        }
    };
});
