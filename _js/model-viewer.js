// 3D character model on the sheet (progressive enhancement).
// The viewer runs inside an iframe (model-viewer.html) with its own
// modern jQuery, so it cannot disturb the sheet's legacy scripts.
// The paperdoll portrait stays visible until the model reports it
// rendered; if anything fails, the portrait simply remains.
(function () {
    var holder = document.getElementById('model3d');
    if (!holder) { return; }
    var config = holder.getAttribute('data-config');
    if (!config) { return; }
    var frame = document.createElement('iframe');
    frame.className = 'model3dFrame';
    frame.setAttribute('scrolling', 'no');
    frame.setAttribute('frameborder', '0');
    frame.src = 'model-viewer.html#' + encodeURIComponent(config);
    holder.appendChild(frame);
    window.addEventListener('message', function (event) {
        if (event.origin !== window.location.origin) { return; }
        if (event.data === 'armory-model3d-ready') {
            holder.parentNode.className += ' model3dActive';
        }
    });
})();
