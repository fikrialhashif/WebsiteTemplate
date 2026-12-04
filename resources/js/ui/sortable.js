import Sortable from 'sortablejs';

export default function initSortable(el) {
    // Beri tahu pembungkus (mis. form dengan Alpine) setiap kali urutan atau induk item berubah.
    Sortable.create(el, {
        ...JSON.parse(el.dataset.options || '{}'),
        onSort: () => el.dispatchEvent(new CustomEvent('sorted', { bubbles: true })),
    });
}
