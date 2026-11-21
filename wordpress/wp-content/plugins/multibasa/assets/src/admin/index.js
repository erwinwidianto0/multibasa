import { createRoot } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import App from './App';
import './styles/admin.css';

const cfg = window.mlbsAdminConfig || {};

if (cfg.nonce) {
	apiFetch.use(apiFetch.createNonceMiddleware(cfg.nonce));
}

const rootEl = document.getElementById('mlbs-admin-root');
if (rootEl) {
	const root = createRoot(rootEl);
	root.render(<App config={cfg} />);
}
