import TomSelect from 'tom-select';

import 'tom-select/dist/css/tom-select.css';

export default function initSelect(el) {
    new TomSelect(el, JSON.parse(el.dataset.options || '{}'));
}
