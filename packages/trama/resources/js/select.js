// What connects a select field of Trama to the Select class inherited from
// Filament. The class draws the control and knows nothing about the server:
// this file gives it the options and keeps its value in step with the form.
import { Select } from '../../inherited/support/resources/js/utilities/select.js'

export default function tramaSelect({
    id,
    value,
    options,
    selectedLabel,
    disabled,
    accessibility,
    searchable = false,
    texts,
}) {
    return {
        value,

        select: null,

        init() {
            this.select = new Select({
                element: this.$refs.select,
                id,
                options,
                state: this.value,
                initialState: this.value,
                initialOptionLabel: selectedLabel,
                isDisabled: disabled,
                accessibilityAttributes: accessibility,
                canSelectPlaceholder: true,
                hasDynamicOptions: false,
                hasDynamicSearchResults: false,
                // A search inside the list the select already has: it asks nothing of the server.
                isSearchable: searchable,
                searchPrompt: texts.searchPrompt,
                searchLabel: texts.searchPrompt,
                noSearchResultsMessage: texts.noSearchResults,
                isMultiple: false,
                placeholder: texts.placeholder,
                clearButtonLabel: texts.clear,
                noOptionsMessage: texts.noOptions,
                onStateChange: (value) => {
                    this.value = value
                },
            })

            // The value may change on the server, for example when a form is reset.
            this.$watch('value', (value) => {
                this.$nextTick(() => {
                    if (this.select && this.select.state !== value) {
                        this.select.state = value
                        this.select.updateSelectedDisplay()
                        this.select.renderOptions()
                    }
                })
            })
        },

        destroy() {
            this.select?.destroy()
            this.select = null
        },
    }
}
