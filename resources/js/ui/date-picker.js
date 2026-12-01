import flatpickr from 'flatpickr';

import 'flatpickr/dist/flatpickr.min.css';

export default function initDatePicker(el) {
    flatpickr(el, JSON.parse(el.dataset.options || '{}'));
}
