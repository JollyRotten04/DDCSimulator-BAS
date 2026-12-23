import './bootstrap';
import gauge from './gauge';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('gauge', gauge);
});
