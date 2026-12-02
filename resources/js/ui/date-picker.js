import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

import 'flatpickr/dist/flatpickr.min.css';

export default function initDatePicker(el) {
    flatpickr(el, { locale: Indonesian, ...JSON.parse(el.dataset.options || '{}') });
}
