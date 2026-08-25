const fs = require('fs');
const path = require('path');
const TerserPlugin = require("terser-webpack-plugin");
const MiniCssExtractPlugin = require("mini-css-extract-plugin");
const CssMinimizerPlugin = require("css-minimizer-webpack-plugin");

const tsRule = {
  test: /\.tsx?$/,
  use: 'ts-loader',
  exclude: /node_modules/,
};

const resolve = {
  extensions: ['.tsx', '.ts', '.js'],
};

const optimization = {
  minimize: true,
  minimizer: [
    new TerserPlugin({
      terserOptions: {
        ecma: undefined,
        parse: {},
        compress: {},
        mangle: true,
        module: false,
        // Deprecated
        output: null,
        format: null,
        toplevel: false,
        nameCache: null,
        ie8: false,
        keep_classnames: undefined,
        keep_fnames: true,
        safari10: false,
      },
    }),
  ],
};

let watchOptions = {
  aggregateTimeout: 200,
  poll: 1000,
  ignored: /node_modules/,
};

// Discover SCSS sources: admin/plugin compile into assets/css-admin, the rest into assets/css
const scssDir = './assets/scss';
const allScss = fs.readdirSync(scssDir).filter((f) => f.endsWith('.scss')).map((f) => scssDir + '/' + f);
const toEntries = (files) => files.reduce((entries, file) => {
  entries[file.split('/').pop().replace(/\.scss$/, '')] = file;
  return entries;
}, {});
const adminScss = toEntries(allScss.filter((f) => /(^|\/)(admin|plugin)\.scss$/.test(f)));
const siteScss = toEntries(allScss.filter((f) => !/(^|\/)(admin|plugin)\.scss$/.test(f)));

// Style-only configs must not ship their entry JS chunks — drop any .js asset before emit
const removeStyleEntryJs = () => ({
  apply(compiler) {
    compiler.hooks.thisCompilation.tap('JetexirRemoveStyleJs', (compilation) => {
      compilation.hooks.processAssets.tap(
        {
          name: 'JetexirRemoveStyleJs',
          stage: compiler.webpack.Compilation.PROCESS_ASSETS_STAGE_ADDITIONAL,
        },
        (assets) => {
          Object.keys(assets).forEach((asset) => {
            if (/\.js(\.map)?$/.test(asset)) {
              delete compilation.assets[asset];
            }
          });
        }
      );
    });
  },
});

const makeStyleConfig = (name, mode, minimize, entries, outPath, filename) => ({
  name: name,
  mode: mode,
  watch: true,
  watchOptions: watchOptions,
  optimization: minimize ? {minimizer: [new CssMinimizerPlugin()]} : {minimize: false},
  entry: entries,
  output: {
    path: path.resolve(outPath),
    clean: false,
  },
  module: {
    rules: [
      {
        test: /\.scss$/,
        // `url: false` keeps url(fonts/images) verbatim instead of emitting those files
        use: [MiniCssExtractPlugin.loader, {loader: 'css-loader', options: {url: false}}, 'sass-loader'],
      },
    ],
  },
  plugins: [new MiniCssExtractPlugin({filename}), removeStyleEntryJs()],
});

module.exports = [
  {
    name: 'site-min',
    mode: 'production',
    watch: true,
    optimization: optimization,
    watchOptions: watchOptions,
    resolve: resolve,
    module: {rules: [tsRule]},

    entry: (() => {
      const toReturn = {};

      const addFiles = (dirpath) => fs.readdirSync(dirpath).forEach((f) => {
        toReturn[f.split('.').slice(0, -1).join('.')] = dirpath + "/" + f;
      });

      addFiles("./assets/js-src");
      //  toReturn["main"] = "./js/index.js";

      return toReturn;
    })(),
    output: {
      path: path.resolve('./assets/js'), filename: "[name].min.js"
    }
  },
  {
    name: 'site',
    mode: 'development',
    devtool: false,
    watch: true,
    optimization: {
      minimize: false,
    },
    watchOptions: watchOptions,
    resolve: resolve,
    module: {rules: [tsRule]},

    entry: (() => {
      const toReturn = {};

      const addFiles = (dirpath) => fs.readdirSync(dirpath).forEach((f) => {
        toReturn[f.split('.').slice(0, -1).join('.')] = dirpath + "/" + f;
      });

      addFiles("./assets/js-src");
      //  toReturn["main"] = "./js/index.js";

      return toReturn;
    })(),
    output: {
      path: path.resolve('./assets/js'), filename: "[name].js"
    }
  },
  {
    name: 'admin-min',
    mode: 'production',
    watch: true,
    optimization: optimization,
    watchOptions: watchOptions,
    resolve: resolve,
    module: {rules: [tsRule]},

    entry: (() => {
      const toReturn = {};

      const addFiles = (dirpath) => fs.readdirSync(dirpath).forEach((f) => {
        toReturn[f.split('.').slice(0, -1).join('.')] = dirpath + "/" + f;
      });

      addFiles("./assets/js-admin-src");

      return toReturn;
    })(),
    output: {
      path: path.resolve('./assets/js-admin'), filename: "[name].min.js"
    }
  },
  {
    name: 'admin',
    mode: 'development',
    devtool: false,
    watch: true,
    optimization: {
      minimize: false,
      nodeEnv: "development",
      splitChunks: false
    },
    watchOptions: watchOptions,
    resolve: resolve,
    module: {rules: [tsRule]},

    entry: (() => {
      const toReturn = {};

      const addFiles = (dirpath) => fs.readdirSync(dirpath).forEach((f) => {
        toReturn[f.split('.').slice(0, -1).join('.')] = dirpath + "/" + f;
      });

      addFiles("./assets/js-admin-src");

      return toReturn;
    })(),
    output: {
      path: path.resolve('./assets/js-admin'), filename: "[name].js"
    }
  },

  // Styles: assets/scss/* -> assets/css/* and assets/css-admin/* (normal + minified)
  makeStyleConfig('site-css-min', 'production', true, siteScss, './assets/css', '[name].min.css'),
  makeStyleConfig('site-css', 'development', false, siteScss, './assets/css', '[name].css'),
  makeStyleConfig('admin-css-min', 'production', true, adminScss, './assets/css-admin', '[name].min.css'),
  makeStyleConfig('admin-css', 'development', false, adminScss, './assets/css-admin', '[name].css'),
];
