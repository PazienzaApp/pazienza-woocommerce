/******/ (() => { // webpackBootstrap
/******/ 	"use strict";
/******/ 	var __webpack_modules__ = ({

/***/ "./src/block.js"
/*!**********************!*\
  !*** ./src/block.js ***!
  \**********************/
(__unused_webpack_module, __webpack_exports__, __webpack_require__) {

__webpack_require__.r(__webpack_exports__);
/* harmony export */ __webpack_require__.d(__webpack_exports__, {
/* harmony export */   "default": () => (__WEBPACK_DEFAULT_EXPORT__)
/* harmony export */ });
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @wordpress/element */ "@wordpress/element");
/* harmony import */ var _wordpress_element__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_wordpress_element__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _woocommerce_blocks_checkout__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! @woocommerce/blocks-checkout */ "@woocommerce/blocks-checkout");
/* harmony import */ var _woocommerce_blocks_checkout__WEBPACK_IMPORTED_MODULE_1___default = /*#__PURE__*/__webpack_require__.n(_woocommerce_blocks_checkout__WEBPACK_IMPORTED_MODULE_1__);
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! @wordpress/i18n */ "@wordpress/i18n");
/* harmony import */ var _wordpress_i18n__WEBPACK_IMPORTED_MODULE_2___default = /*#__PURE__*/__webpack_require__.n(_wordpress_i18n__WEBPACK_IMPORTED_MODULE_2__);
/* harmony import */ var react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__ = __webpack_require__(/*! react/jsx-runtime */ "react/jsx-runtime");
/* harmony import */ var react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3___default = /*#__PURE__*/__webpack_require__.n(react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__);




const NAMESPACE = 'pazienza-for-woocommerce';
const SETTINGS = window.wcSettings?.[`${NAMESPACE}_data`] ?? {};
const FISCAL_REQUIRED = SETTINGS.fiscalCodeRequired ?? false;
const VAT_REQUIRED = SETTINGS.vatRequired ?? false;
const SAVED_TYPE = SETTINGS.savedCustomerType ?? '';
const SAVED_VAT = SETTINGS.savedVatNumber ?? '';
const SAVED_CF = SETTINGS.savedFiscalCode ?? '';
const Block = ({
  checkoutExtensionData
}) => {
  const {
    setExtensionData
  } = checkoutExtensionData;
  const [customerType, setCustomerType] = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(SAVED_TYPE);
  const [vatNumber, setVatNumber] = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(SAVED_VAT);
  const [fiscalCode, setFiscalCode] = (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useState)(SAVED_CF);

  // Inizializza l'extension data con i valori pre-compilati al primo render,
  // altrimenti il form verrebbe inviato con campi vuoti se l'utente non tocca nulla.
  (0,_wordpress_element__WEBPACK_IMPORTED_MODULE_0__.useEffect)(() => {
    if (SAVED_TYPE) setExtensionData(NAMESPACE, 'customer_type', SAVED_TYPE);
    if (SAVED_VAT) setExtensionData(NAMESPACE, 'vat_number', SAVED_VAT);
    if (SAVED_CF) setExtensionData(NAMESPACE, 'fiscal_code', SAVED_CF);
  }, []); // eslint-disable-line react-hooks/exhaustive-deps

  const handleCustomerType = value => {
    setCustomerType(value);
    setExtensionData(NAMESPACE, 'customer_type', value);
    if (value !== 'company') {
      setVatNumber('');
      setExtensionData(NAMESPACE, 'vat_number', '');
    }
  };
  return /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsxs)(react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.Fragment, {
    children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)("p", {
      className: "wc-block-components-checkout-step__description",
      children: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_2__.__)('Tipo cliente', 'pazienza-for-woocommerce')
    }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsxs)("div", {
      className: "wc-block-components-radio-control",
      children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsxs)("label", {
        className: `wc-block-components-radio-control__option${customerType === 'person' ? ' wc-block-components-radio-control__option-checked' : ''}`,
        htmlFor: "pazienza_customer_type_person",
        children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)("input", {
          id: "pazienza_customer_type_person",
          className: "wc-block-components-radio-control__input",
          type: "radio",
          name: "pazienza_customer_type",
          value: "person",
          checked: customerType === 'person',
          onChange: () => handleCustomerType('person')
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)("div", {
          className: "wc-block-components-radio-control__option-layout",
          children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)("div", {
            className: "wc-block-components-radio-control__label-group",
            children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)("span", {
              className: "wc-block-components-radio-control__label",
              children: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_2__.__)('Privato', 'pazienza-for-woocommerce')
            })
          })
        })]
      }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsxs)("label", {
        className: `wc-block-components-radio-control__option${customerType === 'company' ? ' wc-block-components-radio-control__option-checked' : ''}`,
        htmlFor: "pazienza_customer_type_company",
        children: [/*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)("input", {
          id: "pazienza_customer_type_company",
          className: "wc-block-components-radio-control__input",
          type: "radio",
          name: "pazienza_customer_type",
          value: "company",
          checked: customerType === 'company',
          onChange: () => handleCustomerType('company')
        }), /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)("div", {
          className: "wc-block-components-radio-control__option-layout",
          children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)("div", {
            className: "wc-block-components-radio-control__label-group",
            children: /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)("span", {
              className: "wc-block-components-radio-control__label",
              children: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_2__.__)('Azienda / Professionista', 'pazienza-for-woocommerce')
            })
          })
        })]
      })]
    }), customerType === 'company' && /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)(_woocommerce_blocks_checkout__WEBPACK_IMPORTED_MODULE_1__.TextInput, {
      id: "pazienza_vat_number",
      label: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_2__.__)('Partita IVA', 'pazienza-for-woocommerce'),
      value: vatNumber,
      required: VAT_REQUIRED,
      onChange: value => {
        setVatNumber(value);
        setExtensionData(NAMESPACE, 'vat_number', value);
      }
    }), customerType !== '' && /*#__PURE__*/(0,react_jsx_runtime__WEBPACK_IMPORTED_MODULE_3__.jsx)(_woocommerce_blocks_checkout__WEBPACK_IMPORTED_MODULE_1__.TextInput, {
      id: "pazienza_fiscal_code",
      label: (0,_wordpress_i18n__WEBPACK_IMPORTED_MODULE_2__.__)('Codice Fiscale', 'pazienza-for-woocommerce'),
      value: fiscalCode,
      required: FISCAL_REQUIRED,
      onChange: value => {
        setFiscalCode(value);
        setExtensionData(NAMESPACE, 'fiscal_code', value);
      }
    })]
  });
};
/* harmony default export */ const __WEBPACK_DEFAULT_EXPORT__ = (Block);

/***/ },

/***/ "react/jsx-runtime"
/*!**********************************!*\
  !*** external "ReactJSXRuntime" ***!
  \**********************************/
(module) {

module.exports = window["ReactJSXRuntime"];

/***/ },

/***/ "@woocommerce/blocks-checkout"
/*!****************************************!*\
  !*** external ["wc","blocksCheckout"] ***!
  \****************************************/
(module) {

module.exports = window["wc"]["blocksCheckout"];

/***/ },

/***/ "@wordpress/element"
/*!*********************************!*\
  !*** external ["wp","element"] ***!
  \*********************************/
(module) {

module.exports = window["wp"]["element"];

/***/ },

/***/ "@wordpress/i18n"
/*!******************************!*\
  !*** external ["wp","i18n"] ***!
  \******************************/
(module) {

module.exports = window["wp"]["i18n"];

/***/ },

/***/ "./src/block.json"
/*!************************!*\
  !*** ./src/block.json ***!
  \************************/
(module) {

module.exports = /*#__PURE__*/JSON.parse('{"apiVersion":2,"name":"pazienza-for-woocommerce/checkout-fields","version":"0.1.0","title":"Pazienza Checkout Fields","category":"woocommerce","description":"Adds invoicing fields (customer type, VAT, fiscal code) to the checkout.","supports":{"html":false,"align":false,"multiple":false,"reusable":false},"parent":["woocommerce/checkout-contact-information-block"],"attributes":{"lock":{"type":"object","default":{"remove":true,"move":true}}},"textdomain":"pazienza-for-woocommerce"}');

/***/ }

/******/ 	});
/************************************************************************/
/******/ 	// The module cache
/******/ 	const __webpack_module_cache__ = {};
/******/ 	
/******/ 	// The require function
/******/ 	function __webpack_require__(moduleId) {
/******/ 		// Check if module is in cache
/******/ 		const cachedModule = __webpack_module_cache__[moduleId];
/******/ 		if (cachedModule !== undefined) {
/******/ 			return cachedModule.exports;
/******/ 		}
/******/ 		// Create a new module (and put it into the cache)
/******/ 		const module = __webpack_module_cache__[moduleId] = {
/******/ 			// no module.id needed
/******/ 			// no module.loaded needed
/******/ 			exports: {}
/******/ 		};
/******/ 	
/******/ 		// Execute the module function
/******/ 		if (!(moduleId in __webpack_modules__)) {
/******/ 			delete __webpack_module_cache__[moduleId];
/******/ 			const e = new Error("Cannot find module '" + moduleId + "'");
/******/ 			e.code = 'MODULE_NOT_FOUND';
/******/ 			throw e;
/******/ 		}
/******/ 		__webpack_modules__[moduleId](module, module.exports, __webpack_require__);
/******/ 	
/******/ 		// Return the exports of the module
/******/ 		return module.exports;
/******/ 	}
/******/ 	
/************************************************************************/
/******/ 	/* webpack/runtime/compat get default export */
/******/ 	(() => {
/******/ 		// getDefaultExport function for compatibility with non-harmony modules
/******/ 		__webpack_require__.n = (module) => {
/******/ 			const getter = module && module.__esModule ?
/******/ 				() => (module['default']) :
/******/ 				() => (module);
/******/ 			__webpack_require__.d(getter, { a: getter });
/******/ 			return getter;
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/define property getters */
/******/ 	(() => {
/******/ 		// define getter/value functions for harmony exports
/******/ 		__webpack_require__.d = (exports, definition) => {
/******/ 			if(Array.isArray(definition)) {
/******/ 				var i = 0;
/******/ 				while(i < definition.length) {
/******/ 					var key = definition[i++];
/******/ 					var binding = definition[i++];
/******/ 					if(!__webpack_require__.o(exports, key)) {
/******/ 						if(binding === 0) {
/******/ 							Object.defineProperty(exports, key, { enumerable: true, value: definition[i++] });
/******/ 						} else {
/******/ 							Object.defineProperty(exports, key, { enumerable: true, get: binding });
/******/ 						}
/******/ 					} else if(binding === 0) { i++; }
/******/ 				}
/******/ 			} else {
/******/ 				for(var key in definition) {
/******/ 					if(__webpack_require__.o(definition, key) && !__webpack_require__.o(exports, key)) {
/******/ 						Object.defineProperty(exports, key, { enumerable: true, get: definition[key] });
/******/ 					}
/******/ 				}
/******/ 			}
/******/ 		};
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/hasOwnProperty shorthand */
/******/ 	(() => {
/******/ 		__webpack_require__.o = (obj, prop) => (Object.hasOwn(obj, prop))
/******/ 	})();
/******/ 	
/******/ 	/* webpack/runtime/make namespace object */
/******/ 	(() => {
/******/ 		// define __esModule on exports
/******/ 		__webpack_require__.r = (exports) => {
/******/ 			if(Symbol.toStringTag) {
/******/ 				Object.defineProperty(exports, Symbol.toStringTag, { value: 'Module' });
/******/ 			}
/******/ 			Object.defineProperty(exports, '__esModule', { value: true });
/******/ 		};
/******/ 	})();
/******/ 	
/************************************************************************/
let __webpack_exports__ = {};
// This entry needs to be wrapped in an IIFE because it needs to be isolated against other modules in the chunk.
(() => {
/*!**********************!*\
  !*** ./src/index.js ***!
  \**********************/
__webpack_require__.r(__webpack_exports__);
/* harmony import */ var _woocommerce_blocks_checkout__WEBPACK_IMPORTED_MODULE_0__ = __webpack_require__(/*! @woocommerce/blocks-checkout */ "@woocommerce/blocks-checkout");
/* harmony import */ var _woocommerce_blocks_checkout__WEBPACK_IMPORTED_MODULE_0___default = /*#__PURE__*/__webpack_require__.n(_woocommerce_blocks_checkout__WEBPACK_IMPORTED_MODULE_0__);
/* harmony import */ var _block__WEBPACK_IMPORTED_MODULE_1__ = __webpack_require__(/*! ./block */ "./src/block.js");
/* harmony import */ var _block_json__WEBPACK_IMPORTED_MODULE_2__ = __webpack_require__(/*! ./block.json */ "./src/block.json");



(0,_woocommerce_blocks_checkout__WEBPACK_IMPORTED_MODULE_0__.registerCheckoutBlock)({
  metadata: _block_json__WEBPACK_IMPORTED_MODULE_2__,
  component: _block__WEBPACK_IMPORTED_MODULE_1__["default"]
});
})();

/******/ })()
;
//# sourceMappingURL=index.js.map