(function () {
    'use strict';

    // Убираем внешний белый фон у фото товара через заливку с краёв
    function removeWhiteBackgroundFromImage(img) {
        if (!img || img.dataset.bgProcessed === '1') {
            return;
        }

        var nw = img.naturalWidth;
        var nh = img.naturalHeight;
        if (!nw || !nh) {
            return;
        }

        img.dataset.bgProcessed = '1';

        try {
            var maxDim = 640;
            var scale = Math.min(1, maxDim / Math.max(nw, nh));
            var w = Math.max(1, Math.round(nw * scale));
            var h = Math.max(1, Math.round(nh * scale));

            var canvas = document.createElement('canvas');
            canvas.width = w;
            canvas.height = h;
            var ctx = canvas.getContext('2d', { willReadFrequently: true });
            if (!ctx) {
                return;
            }

            ctx.drawImage(img, 0, 0, w, h);
            var imgData = ctx.getImageData(0, 0, w, h);
            var data = imgData.data;
            var totalPixels = w * h;
            var visited = new Uint8Array(totalPixels);
            var queue = new Int32Array(totalPixels);
            var head = 0;
            var tail = 0;

            function isSeedWhite(idx) {
                var o = idx * 4;
                if (data[o + 3] < 16) {
                    return true;
                }
                var r = data[o];
                var g = data[o + 1];
                var b = data[o + 2];
                var maxC = Math.max(r, g, b);
                var minC = Math.min(r, g, b);
                return r >= 242 && g >= 242 && b >= 242 && (maxC - minC) <= 14;
            }

            function canFloodTo(fromIdx, toIdx) {
                var fo = fromIdx * 4;
                var to = toIdx * 4;
                if (data[to + 3] < 16) {
                    return true;
                }
                var r = data[to];
                var g = data[to + 1];
                var b = data[to + 2];
                var maxC = Math.max(r, g, b);
                var minC = Math.min(r, g, b);
                if (r < 240 || g < 240 || b < 240 || (maxC - minC) > 14) {
                    return false;
                }
                var diff = Math.abs(r - data[fo]) + Math.abs(g - data[fo + 1]) + Math.abs(b - data[fo + 2]);
                return diff <= 20;
            }

            var x, y, idx;
            for (x = 0; x < w; x++) {
                idx = x;
                if (!visited[idx] && isSeedWhite(idx)) {
                    visited[idx] = 1;
                    queue[tail++] = idx;
                }
                idx = (h - 1) * w + x;
                if (!visited[idx] && isSeedWhite(idx)) {
                    visited[idx] = 1;
                    queue[tail++] = idx;
                }
            }
            for (y = 1; y < h - 1; y++) {
                idx = y * w;
                if (!visited[idx] && isSeedWhite(idx)) {
                    visited[idx] = 1;
                    queue[tail++] = idx;
                }
                idx = y * w + (w - 1);
                if (!visited[idx] && isSeedWhite(idx)) {
                    visited[idx] = 1;
                    queue[tail++] = idx;
                }
            }

            if (tail === 0) {
                return;
            }

            while (head < tail) {
                var cur = queue[head++];
                var cx = cur % w;
                var cy = (cur - cx) / w;
                var next;

                if (cx > 0) {
                    next = cur - 1;
                    if (!visited[next] && canFloodTo(cur, next)) {
                        visited[next] = 1;
                        queue[tail++] = next;
                    }
                }
                if (cx < w - 1) {
                    next = cur + 1;
                    if (!visited[next] && canFloodTo(cur, next)) {
                        visited[next] = 1;
                        queue[tail++] = next;
                    }
                }
                if (cy > 0) {
                    next = cur - w;
                    if (!visited[next] && canFloodTo(cur, next)) {
                        visited[next] = 1;
                        queue[tail++] = next;
                    }
                }
                if (cy < h - 1) {
                    next = cur + w;
                    if (!visited[next] && canFloodTo(cur, next)) {
                        visited[next] = 1;
                        queue[tail++] = next;
                    }
                }
            }

            for (var i = 0; i < totalPixels; i++) {
                if (visited[i]) {
                    data[i * 4 + 3] = 0;
                } else {
                    var px = i % w;
                    var py = (i - px) / w;
                    var touchesBg =
                        (px > 0 && visited[i - 1]) ||
                        (px < w - 1 && visited[i + 1]) ||
                        (py > 0 && visited[i - w]) ||
                        (py < h - 1 && visited[i + w]);

                    if (touchesBg) {
                        var po = i * 4;
                        var pr = data[po];
                        var pg = data[po + 1];
                        var pb = data[po + 2];
                        var lum = (pr + pg + pb) / 3;
                        var chroma = Math.max(pr, pg, pb) - Math.min(pr, pg, pb);
                        if (lum > 210 && chroma <= 18) {
                            var factor = Math.max(0, Math.min(1, (242 - lum) / 32));
                            data[po + 3] = Math.round(data[po + 3] * factor);
                        }
                    }
                }
            }

            ctx.putImageData(imgData, 0, 0);
            var cutoutUrl = canvas.toDataURL('image/png');
            img.removeAttribute('srcset');
            img.removeAttribute('sizes');
            img.classList.add('is-cutout');
            img.src = cutoutUrl;
        } catch (e) {
        }
    }

    // Запускаем обработку всех картинок слайдера
    function processSlideImages(root) {
        var images = (root || document).querySelectorAll('.technoshop-slide-product-img');
        images.forEach(function (img) {
            if (img.complete && img.naturalWidth > 0) {
                removeWhiteBackgroundFromImage(img);
            } else {
                img.addEventListener('load', function onImgLoad() {
                    img.removeEventListener('load', onImgLoad);
                    removeWhiteBackgroundFromImage(img);
                });
            }
        });
    }

    // Инициализация стрелок, точек и автопрокрутки
    function initSlider(slider) {
        processSlideImages(slider);

        var track = slider.querySelector('.technoshop-slider-track');
        var slides = slider.querySelectorAll('.technoshop-slide');
        var prevBtn = slider.querySelector('.technoshop-slider-prev');
        var nextBtn = slider.querySelector('.technoshop-slider-next');
        var dots = slider.querySelectorAll('.technoshop-slider-dot');

        if (!track || slides.length <= 1) {
            return;
        }

        var current = 0;
        var total = slides.length;
        var timer = null;

        function goTo(index) {
            current = (index + total) % total;
            track.style.transform = 'translateX(-' + (current * 100) + '%)';

            dots.forEach(function (dot, i) {
                if (i === current) {
                    dot.classList.add('is-active');
                } else {
                    dot.classList.remove('is-active');
                }
            });
        }

        function startAuto() {
            stopAuto();
            timer = setInterval(function () {
                goTo(current + 1);
            }, 4500);
        }

        function stopAuto() {
            if (timer) {
                clearInterval(timer);
                timer = null;
            }
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                goTo(current - 1);
                startAuto();
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                goTo(current + 1);
                startAuto();
            });
        }

        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () {
                goTo(i);
                startAuto();
            });
        });

        slider.addEventListener('mouseenter', stopAuto);
        slider.addEventListener('mouseleave', startAuto);

        goTo(0);
        startAuto();
    }

    function initAllSliders() {
        document.querySelectorAll('.technoshop-slider').forEach(initSlider);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllSliders);
    } else {
        initAllSliders();
    }
})();
