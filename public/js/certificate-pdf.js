/**
 * Builds the certificate as a real A4 landscape PDF in the browser, with no library:
 * the certificate is drawn on a canvas (the browser shapes Arabic text correctly),
 * saved as a JPEG, and wrapped in a one-page PDF file.
 */
(function () {
    var button = document.querySelector('[data-certificate-pdf]');

    if (!button) { return; }

    var data = JSON.parse(button.dataset.certificatePdf);
    var rtl = document.documentElement.dir === 'rtl';
    var font = getComputedStyle(document.body).fontFamily;

    function loadImage(src) {
        return new Promise(function (resolve) {
            var image = new Image();
            image.onload = function () { resolve(image); };
            image.onerror = function () { resolve(null); };
            image.src = src;
        });
    }

    function draw(logo) {
        var width = 2480, height = 1754, u = width / 1000;
        var canvas = document.createElement('canvas');
        var ctx = canvas.getContext('2d');

        canvas.width = width;
        canvas.height = height;
        ctx.direction = rtl ? 'rtl' : 'ltr';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';

        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);
        ctx.strokeStyle = '#1e293b';
        ctx.lineWidth = 14 * u;
        ctx.strokeRect(7 * u, 7 * u, width - 14 * u, height - 14 * u);
        ctx.strokeStyle = '#eab308';
        ctx.lineWidth = 3 * u;
        ctx.strokeRect(27.5 * u, 27.5 * u, width - 55 * u, height - 55 * u);

        function text(value, y, size, color, weight, spacing) {
            ctx.font = (weight || 400) + ' ' + size * u + 'px ' + font;
            ctx.fillStyle = color;
            if ('letterSpacing' in ctx) { ctx.letterSpacing = (spacing || 0) * u + 'px'; }
            ctx.fillText(value, width / 2, y * u, width - 160 * u);
            if ('letterSpacing' in ctx) { ctx.letterSpacing = '0px'; }
        }

        var top = 120;

        if (logo) {
            var logoHeight = 56 * u, logoWidth = logo.width * (logoHeight / logo.height);
            ctx.drawImage(logo, (width - logoWidth) / 2, top * u, logoWidth, logoHeight);
        }

        text(data.heading.toUpperCase(), 225, 17, '#64748b', 700, rtl ? 0 : 4);
        text(data.certifies, 275, 17, '#64748b');
        text(data.name, 345, 46, '#1e293b', 700);

        ctx.font = '700 ' + 46 * u + 'px ' + font;
        var lineWidth = Math.min(ctx.measureText(data.name).width + 64 * u, width - 200 * u);
        ctx.fillStyle = '#eab308';
        ctx.fillRect((width - lineWidth) / 2, 385 * u, lineWidth, 2 * u);

        text(data.completed, 430, 17, '#64748b');
        text(data.course, 490, 32, '#206bc4', 600);

        var columns = rtl ? data.columns.slice().reverse() : data.columns;
        columns.forEach(function (column, index) {
            var x = width / 2 + (index - 1) * 230 * u;
            ctx.textAlign = 'center';
            ctx.font = '700 ' + 17 * u + 'px ' + font;
            ctx.fillStyle = '#1e293b';
            ctx.fillText(column.value, x, 580 * u, 210 * u);
            ctx.fillStyle = '#e2e8f0';
            ctx.fillRect(x - 80 * u, 600 * u, 160 * u, 1 * u);
            ctx.font = '400 ' + 14 * u + 'px ' + font;
            ctx.fillStyle = '#64748b';
            ctx.fillText(column.label, x, 622 * u, 210 * u);
        });

        text(data.verify, 650, 13, '#64748b');

        var sealX = rtl ? 100 * u : width - 100 * u, sealY = height - 100 * u;
        ctx.beginPath();
        ctx.arc(sealX, sealY, 48 * u, 0, Math.PI * 2);
        ctx.fillStyle = '#eab308';
        ctx.fill();
        ctx.beginPath();
        for (var i = 0; i < 10; i++) {
            var radius = i % 2 === 0 ? 26 * u : 11 * u, angle = Math.PI / 5 * i - Math.PI / 2;
            ctx[i === 0 ? 'moveTo' : 'lineTo'](sealX + radius * Math.cos(angle), sealY + radius * Math.sin(angle));
        }
        ctx.closePath();
        ctx.fillStyle = '#ffffff';
        ctx.fill();

        return canvas;
    }

    /** A one-page PDF (A4 landscape) holding the JPEG. */
    function pdfFromJpeg(jpeg, imageWidth, imageHeight) {
        var encoder = new TextEncoder(), parts = [], offsets = [], length = 0;

        function add(chunk) {
            var bytes = typeof chunk === 'string' ? encoder.encode(chunk) : chunk;
            parts.push(bytes);
            length += bytes.length;
        }

        function object(number, body) {
            offsets[number] = length;
            add(number + ' 0 obj\n' + body + '\nendobj\n');
        }

        var content = 'q 842 0 0 595 0 0 cm /Im0 Do Q';

        add('%PDF-1.4\n');
        object(1, '<< /Type /Catalog /Pages 2 0 R >>');
        object(2, '<< /Type /Pages /Kids [3 0 R] /Count 1 >>');
        object(3, '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>');
        offsets[4] = length;
        add('4 0 obj\n<< /Type /XObject /Subtype /Image /Width ' + imageWidth + ' /Height ' + imageHeight
            + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + jpeg.length + ' >>\nstream\n');
        add(jpeg);
        add('\nendstream\nendobj\n');
        object(5, '<< /Length ' + content.length + ' >>\nstream\n' + content + '\nendstream');
        object(6, '<< /Title (Raqeeb Courses certificate ' + data.code + ') /Producer (Raqeeb Courses) >>');

        var xref = length;
        add('xref\n0 7\n0000000000 65535 f \n' + offsets.slice(1).map(function (offset) {
            return String(offset).padStart(10, '0') + ' 00000 n \n';
        }).join(''));
        add('trailer\n<< /Size 7 /Root 1 0 R /Info 6 0 R >>\nstartxref\n' + xref + '\n%%EOF\n');

        return new Blob(parts, { type: 'application/pdf' });
    }

    button.addEventListener('click', async function () {
        button.disabled = true;
        button.classList.add('btn-loading');

        try {
            if (document.fonts) { await document.fonts.ready; }
            var canvas = draw(await loadImage(data.logo));
            var jpeg = await new Promise(function (resolve) { canvas.toBlob(resolve, 'image/jpeg', 0.92); });
            var pdf = pdfFromJpeg(new Uint8Array(await jpeg.arrayBuffer()), canvas.width, canvas.height);
            var link = document.createElement('a');

            link.href = URL.createObjectURL(pdf);
            link.download = 'raqeeb-certificate-' + data.code + '.pdf';
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(function () { URL.revokeObjectURL(link.href); }, 10000);
        } catch (error) {
            window.print();
        } finally {
            button.disabled = false;
            button.classList.remove('btn-loading');
        }
    });

    window.certificatePdf = { draw: draw, pdfFromJpeg: pdfFromJpeg, loadImage: loadImage, data: data };
})();
