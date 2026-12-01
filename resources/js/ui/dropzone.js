import Dropzone from 'dropzone';

import 'dropzone/dist/dropzone.css';

export default function initDropzone(el) {
    Dropzone.autoDiscover = false;

    new Dropzone(el, JSON.parse(el.dataset.options || '{}'));
}
