import './bootstrap';
import { createApp } from 'vue';
import ActiveOrdersBoard from './components/ActiveOrdersBoard.vue';

const mount = document.getElementById('dispatcher-board');
if (mount) {
    createApp(ActiveOrdersBoard).mount(mount);
}
