import Sortable from 'sortablejs';

export default function initSortable(el) {
    Sortable.create(el, JSON.parse(el.dataset.options || '{}'));
}
