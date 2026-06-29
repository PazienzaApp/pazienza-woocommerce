import { useState, useEffect } from '@wordpress/element';
import { TextInput } from '@woocommerce/blocks-checkout';
import { __ } from '@wordpress/i18n';

const NAMESPACE = 'pazienza-for-woocommerce';

const SETTINGS = window.wcSettings?.[`${ NAMESPACE }_data`] ?? {};
const FISCAL_REQUIRED = SETTINGS.fiscalCodeRequired ?? false;
const VAT_REQUIRED    = SETTINGS.vatRequired        ?? false;
const SAVED_TYPE      = SETTINGS.savedCustomerType  ?? '';
const SAVED_VAT       = SETTINGS.savedVatNumber     ?? '';
const SAVED_CF        = SETTINGS.savedFiscalCode    ?? '';

const Block = ({ checkoutExtensionData }) => {
    const { setExtensionData } = checkoutExtensionData;

    const [customerType, setCustomerType] = useState(SAVED_TYPE);
    const [vatNumber,    setVatNumber]    = useState(SAVED_VAT);
    const [fiscalCode,   setFiscalCode]   = useState(SAVED_CF);

    // Inizializza l'extension data con i valori pre-compilati al primo render,
    // altrimenti il form verrebbe inviato con campi vuoti se l'utente non tocca nulla.
    useEffect(() => {
        if (SAVED_TYPE) setExtensionData(NAMESPACE, 'customer_type', SAVED_TYPE);
        if (SAVED_VAT)  setExtensionData(NAMESPACE, 'vat_number',    SAVED_VAT);
        if (SAVED_CF)   setExtensionData(NAMESPACE, 'fiscal_code',   SAVED_CF);
    }, []); // eslint-disable-line react-hooks/exhaustive-deps

    const handleCustomerType = (value) => {
        setCustomerType(value);
        setExtensionData(NAMESPACE, 'customer_type', value);
        if (value !== 'company') {
            setVatNumber('');
            setExtensionData(NAMESPACE, 'vat_number', '');
        }
    };

    return (
        <>
            <p className="wc-block-components-checkout-step__description">
                { __('Tipo cliente', 'pazienza-for-woocommerce') }
            </p>

            <div className="wc-block-components-radio-control">
                <label
                    className={ `wc-block-components-radio-control__option${ customerType === 'person' ? ' wc-block-components-radio-control__option-checked' : '' }` }
                    htmlFor="pazienza_customer_type_person"
                >
                    <input
                        id="pazienza_customer_type_person"
                        className="wc-block-components-radio-control__input"
                        type="radio"
                        name="pazienza_customer_type"
                        value="person"
                        checked={ customerType === 'person' }
                        onChange={ () => handleCustomerType('person') }
                    />
                    <div className="wc-block-components-radio-control__option-layout">
                        <div className="wc-block-components-radio-control__label-group">
                            <span className="wc-block-components-radio-control__label">
                                { __('Privato', 'pazienza-for-woocommerce') }
                            </span>
                        </div>
                    </div>
                </label>

                <label
                    className={ `wc-block-components-radio-control__option${ customerType === 'company' ? ' wc-block-components-radio-control__option-checked' : '' }` }
                    htmlFor="pazienza_customer_type_company"
                >
                    <input
                        id="pazienza_customer_type_company"
                        className="wc-block-components-radio-control__input"
                        type="radio"
                        name="pazienza_customer_type"
                        value="company"
                        checked={ customerType === 'company' }
                        onChange={ () => handleCustomerType('company') }
                    />
                    <div className="wc-block-components-radio-control__option-layout">
                        <div className="wc-block-components-radio-control__label-group">
                            <span className="wc-block-components-radio-control__label">
                                { __('Azienda / Professionista', 'pazienza-for-woocommerce') }
                            </span>
                        </div>
                    </div>
                </label>
            </div>

            { customerType === 'company' && (
                <TextInput
                    id="pazienza_vat_number"
                    label={ __('Partita IVA', 'pazienza-for-woocommerce') }
                    value={ vatNumber }
                    required={ VAT_REQUIRED }
                    onChange={ (value) => {
                        setVatNumber(value);
                        setExtensionData(NAMESPACE, 'vat_number', value);
                    } }
                />
            ) }

            { customerType !== '' && (
                <TextInput
                    id="pazienza_fiscal_code"
                    label={ __('Codice Fiscale', 'pazienza-for-woocommerce') }
                    value={ fiscalCode }
                    required={ FISCAL_REQUIRED }
                    onChange={ (value) => {
                        setFiscalCode(value);
                        setExtensionData(NAMESPACE, 'fiscal_code', value);
                    } }
                />
            ) }

        </>
    );
};

export default Block;
