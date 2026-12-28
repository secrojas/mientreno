<x-sidebar.link icon="studies" :href="route('medical.index')" :active="request()->routeIs('medical.index', 'medical.report')">Estudios</x-sidebar.link>
<x-sidebar.link icon="orders" :href="route('medical.orders.index')" :active="request()->routeIs('medical.orders.*')">Órdenes</x-sidebar.link>
<x-sidebar.link icon="doctors" :href="route('medical.index').'#medicos'">Médicos</x-sidebar.link>
