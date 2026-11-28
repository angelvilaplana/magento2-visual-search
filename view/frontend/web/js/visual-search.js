define([
    'jquery',
    'mage/translate',
    'mage/cookies'
], function ($, $t) {
    'use strict';

    var JPEG_QUALITY = 0.95,
        THUMBNAIL_QUALITY = 0.8,
        THUMBNAIL_SIDE = 240,
        BACKGROUND_COLOR = '#ffffff';

    function draw(bitmap, maxSide) {
        var scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height)),
            canvas = document.createElement('canvas'),
            context = canvas.getContext('2d');

        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        context.fillStyle = BACKGROUND_COLOR;
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);

        return canvas;
    }

    function prepare(file, maxSide) {
        return createImageBitmap(file).then(function (bitmap) {
            var upload = draw(bitmap, maxSide),
                thumbnail = draw(bitmap, THUMBNAIL_SIDE).toDataURL('image/jpeg', THUMBNAIL_QUALITY);

            bitmap.close();

            return new Promise(function (resolve) {
                upload.toBlob(function (image) {
                    resolve({image: image, thumbnail: thumbnail});
                }, 'image/jpeg', JPEG_QUALITY);
            });
        });
    }

    function savePhoto(storageKey, thumbnail) {
        try {
            window.sessionStorage.setItem(storageKey, thumbnail);
        } catch (error) {
            return;
        }
    }

    function upload(url, image) {
        var data = new FormData();

        data.append('image', image, 'image.jpg');
        data.append('form_key', $.mage.cookies.get('form_key'));

        return fetch(url, {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (result) {
                if (!response.ok || !result.redirectUrl || !result.token) {
                    throw new Error(result.message || $t('Something went wrong. Please try again later.'));
                }

                return result;
            });
        });
    }

    function getDroppedImageUrl(dataTransfer) {
        var html = dataTransfer.getData('text/html'),
            image = html ? new DOMParser().parseFromString(html, 'text/html').querySelector('img') : null;

        return image ? image.src : dataTransfer.getData('text/uri-list').split('\n')[0].trim();
    }

    function getDroppedImage(dataTransfer) {
        var file = dataTransfer.files[0],
            url = file ? '' : getDroppedImageUrl(dataTransfer);

        if (file) {
            return Promise.resolve(file);
        }

        if (!url) {
            return Promise.reject(new Error($t('Please select an image.')));
        }

        return fetch(url, {
            credentials: 'omit'
        }).then(function (response) {
            if (!response.ok) {
                throw new Error();
            }

            return response.blob();
        }).catch(function () {
            throw new Error($t('This image cannot be loaded. Save it to your device and drop the file instead.'));
        });
    }

    function hasDraggedContent(event) {
        var types = Array.from(event.originalEvent.dataTransfer.types);

        return types.includes('Files') || types.includes('text/uri-list');
    }

    return function (config, element) {
        var root = $(element),
            input = root.find('[data-role="visual-search-input"]'),
            message = root.find('[data-role="visual-search-message"]'),
            dropZone = root.closest('form'),
            dragDepth = 0;

        function showMessage(text) {
            message.text(text).toggleClass('visible', !!text);
        }

        function setBusy(busy) {
            root.toggleClass('loading', busy);
            input.prop('disabled', busy);
            $('body').trigger(busy ? 'processStart' : 'processStop');
        }

        function search(image) {
            if (root.hasClass('loading')) {
                return;
            }

            if (!image.type.startsWith('image/')) {
                showMessage($t('Please select an image.'));

                return;
            }

            setBusy(true);
            showMessage($t('Searching similar products...'));

            prepare(image, config.maxImageSide)
                .then(function (prepared) {
                    if (prepared.image.size > config.maxFileSize) {
                        throw new Error($t('The image is too large.'));
                    }

                    return upload(config.searchUrl, prepared.image).then(function (result) {
                        savePhoto(config.photoStorageKeyPrefix + result.token, prepared.thumbnail);
                        window.location.assign(result.redirectUrl);
                    });
                })
                .catch(function (error) {
                    setBusy(false);
                    showMessage(error.message);
                });
        }

        if (window.matchMedia('(pointer: coarse)').matches) {
            input.attr('capture', 'environment');
        }

        input.on('change', function () {
            var file = this.files[0];

            this.value = '';

            if (file) {
                search(file);
            }
        });

        dropZone.on('dragenter', function (event) {
            if (!hasDraggedContent(event)) {
                return;
            }

            if (dragDepth++ === 0) {
                dropZone.addClass('visual-search-dropping');
                showMessage($t('Drop an image to search similar products'));
            }
        });

        dropZone.on('dragover', function (event) {
            if (hasDraggedContent(event)) {
                event.preventDefault();
            }
        });

        dropZone.on('dragleave', function () {
            if (dragDepth > 0 && --dragDepth === 0) {
                dropZone.removeClass('visual-search-dropping');
                showMessage('');
            }
        });

        dropZone.on('drop', function (event) {
            if (!hasDraggedContent(event)) {
                return;
            }

            event.preventDefault();
            dragDepth = 0;
            dropZone.removeClass('visual-search-dropping');
            getDroppedImage(event.originalEvent.dataTransfer).then(search, function (error) {
                showMessage(error.message);
            });
        });
    };
});
