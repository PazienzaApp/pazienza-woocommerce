const defaultConfig = require('@wordpress/scripts/config/webpack.config');
const DependencyExtractionPlugin = require('@wordpress/dependency-extraction-webpack-plugin');
const path = require('path');

// Rimuovi il DependencyExtractionPlugin del default config per sostituirlo
// con uno configurato anche per i pacchetti @woocommerce/*.
const plugins = (defaultConfig.plugins || []).filter(
    (p) => p.constructor.name !== 'DependencyExtractionWebpackPlugin'
);

module.exports = {
    ...defaultConfig,
    entry: { index: path.resolve(__dirname, 'src/index.js') },
    output: {
        ...defaultConfig.output,
        path: path.resolve(__dirname, 'build'),
    },
    plugins: [
        ...plugins,
        new DependencyExtractionPlugin({
            requestToExternal(request) {
                if (request === '@woocommerce/blocks-checkout') return ['wc', 'blocksCheckout'];
                if (request === '@woocommerce/blocks-registry')  return ['wc', 'blocksRegistry'];
                if (request === '@woocommerce/settings')         return ['wc', 'wcSettings'];
            },
            requestToHandle(request) {
                if (request === '@woocommerce/blocks-checkout') return 'wc-blocks-checkout';
                if (request === '@woocommerce/blocks-registry')  return 'wc-blocks-registry';
                if (request === '@woocommerce/settings')         return 'wc-settings';
            },
        }),
    ],
};
