/**
 * Binotel WebSocket client (browser ESM).
 *
 * Підключається до wss://ws.binotel.com:9002, відповідає на auth-prompt
 * `Connected to Binotel WebSocket. Please, authorise!` повідомленням
 * `{ task: 'authLikeService', key, secret }`, після чого вмикає реальний
 * стрім подій. Подальші повідомлення передаються у `onEvent`.
 *
 * Безпека: ваш `secret` стає видимим у браузері. Або:
 *   1) використовуйте окремі read-only WS-credentials (різні від REST API),
 *   2) видавайте короткоживучі токени через GET /binotel/ws-credentials
 *      (див. docs у README), і викидайте їх після відключення.
 */

/**
 * @typedef {Object} BinotelWsOptions
 * @property {string} key
 * @property {string} secret
 * @property {string} [url='wss://ws.binotel.com:9002']
 * @property {(event: any) => void} [onEvent]
 * @property {(error: Event) => void} [onError]
 * @property {(authorised: boolean) => void} [onOpen]
 * @property {() => void} [onClose]
 * @property {boolean} [autoReconnect=true]
 * @property {number} [reconnectDelayMs=2000]
 */

const AUTH_PROMPT = 'Connected to Binotel WebSocket. Please, authorise!';

/**
 * @param {BinotelWsOptions} options
 * @returns {{ socket: WebSocket | null, close: () => void }}
 */
export function connectBinotel(options) {
    const {
        key,
        secret,
        url = 'wss://ws.binotel.com:9002',
        onEvent = () => {},
        onError = () => {},
        onOpen = () => {},
        onClose = () => {},
        autoReconnect = true,
        reconnectDelayMs = 2000,
    } = options;

    let socket = null;
    let closedByUser = false;

    function open() {
        socket = new WebSocket(url);

        socket.onopen = () => {
            onOpen(false);
        };

        socket.onmessage = (event) => {
            const text = typeof event.data === 'string' ? event.data : '';

            if (text.indexOf(AUTH_PROMPT) !== -1) {
                socket.send(JSON.stringify({ task: 'authLikeService', key, secret }));
                onOpen(true);
                return;
            }

            try {
                onEvent(JSON.parse(text));
            } catch {
                onEvent({ raw: text });
            }
        };

        socket.onerror = (e) => onError(e);

        socket.onclose = () => {
            onClose();
            if (autoReconnect && !closedByUser) {
                setTimeout(open, reconnectDelayMs);
            }
        };
    }

    open();

    return {
        get socket() {
            return socket;
        },
        close() {
            closedByUser = true;
            if (socket) socket.close();
        },
    };
}
