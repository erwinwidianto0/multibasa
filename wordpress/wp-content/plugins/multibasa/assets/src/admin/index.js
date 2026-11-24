import { createRoot } from '@wordpress/element';
import apiFetch from '@wordpress/api-fetch';
import './components/arc/foundation.css';
import './styles/admin.css';
import App from './App';

const cfg = window.mlbsAdminConfig || {};

if (cfg.nonce) {
	apiFetch.use(apiFetch.createNonceMiddleware(cfg.nonce));
}

const rootEl = document.getElementById('mlbs-admin-root');
if (rootEl) {
	const root = createRoot(rootEl);
	root.render(<App config={cfg} />);
}
