(function(wp) {
    var el = wp.element.createElement;
    var registerBlockType = wp.blocks.registerBlockType;
    var SelectControl = wp.components.SelectControl;
    var Placeholder = wp.components.Placeholder;
    var serverSideRender = wp.serverSideRender;
    var __ = wp.i18n.__;

    registerBlockType('nsol/form-block', {
        title: nsolFormBlock.i18n.blockTitle || 'NSOL Form',
        description: nsolFormBlock.i18n.blockDescription || 'Display an NSOL Form Builder form.',
        icon: 'feedback',
        category: 'widgets',
        attributes: {
            formId: {
                type: 'number',
                default: 0
            },
            className: {
                type: 'string',
                default: ''
            }
        },
        edit: function(props) {
            var formId = props.attributes.formId;
            var forms = nsolFormBlock.forms || [];

            if (!formId) {
                return el(Placeholder, {
                    icon: 'feedback',
                    label: nsolFormBlock.i18n.blockTitle || 'NSOL Form',
                    instructions: nsolFormBlock.i18n.chooseForm || 'Choose a form to display'
                },
                    el(SelectControl, {
                        label: nsolFormBlock.i18n.selectForm || 'Select Form',
                        value: formId,
                        options: [
                            { label: nsolFormBlock.i18n.selectForm || 'Select Form...', value: 0 },
                            ...forms.map(function(f) {
                                return { label: f.label, value: f.value };
                            })
                        ],
                        onChange: function(value) {
                            props.setAttributes({ formId: parseInt(value) });
                        }
                    })
                );
            }

            return el('div', { className: props.className },
                el(serverSideRender, {
                    block: 'nsol/form-block',
                    attributes: props.attributes
                })
            );
        },
        save: function() {
            return null;
        }
    });
})(window.wp);
