import TomSelect from 'tom-select';

import 'tom-select/dist/css/tom-select.css';

export default function initSelect(el) {
    new TomSelect(el, {
        render: { no_results: () => '<div class="no-results">Tidak ada hasil</div>' },
        ...JSON.parse(el.dataset.options || '{}'),
    });
}
