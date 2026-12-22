<template>
	<div :class="'theming__preview--' + theme.id" class="theming__preview">
		<div class="theming__preview-image" :style="{ backgroundImage: 'url(' + img + ')' }" @click="onToggle" />
		<div class="theming__preview-description">
			<h3>{{ theme.title }}</h3>
			<p>{{ theme.description }}</p>
			<span v-if="enforced" class="theming__preview-warning" role="note">
				{{ t('nmcsettings', 'Theme selection is enforced') }}
			</span>
			<NcCheckboxRadioSwitch
				v-model="checkboxValue"
				class="theming__preview-toggle"
				:disabled="enforced"
				:name="name"
				:type="switchType"
				:value="unique ? undefined : theme.id">
				{{ theme.enableLabel }}
			</NcCheckboxRadioSwitch>
		</div>
	</div>
</template>

<script>
import { generateFilePath } from '@nextcloud/router'
import NcCheckboxRadioSwitch from '@nextcloud/vue/components/NcCheckboxRadioSwitch'

export default {
	name: 'ItemPreview',
	components: {
		NcCheckboxRadioSwitch,
	},

	props: {
		enforced: {
			type: Boolean,
			default: false,
		},

		selected: {
			type: Boolean,
			default: false,
		},

		theme: {
			type: Object,
			required: true,
		},

		type: {
			type: String,
			default: '',
		},

		unique: {
			type: Boolean,
			default: false,
		},
	},

	emits: ['change'],

	computed: {
		switchType() {
			return this.unique ? 'switch' : 'radio'
		},

		name() {
			return !this.unique ? this.type : undefined
		},

		img() {
			return generateFilePath('nmcsettings', 'img', this.theme.id + '.jpg')
		},

		checkboxValue: {
			get() {
				return this.unique
					? this.checked
					: (this.checked ? this.theme.id : '')
			},

			set(value) {
				if (this.unique) {
					this.checked = value === true
				} else if (value === this.theme.id) {
					this.checked = true
				}
			},
		},

		checked: {
			get() {
				return this.selected
			},

			set(checked) {
				if (this.enforced) {
					return
				}

				// If this is a radio, we can only enable
				if (!this.unique) {
					this.$emit('change', { enabled: true, id: this.theme.id })
					return
				}

				// If this is a switch, we can disable the theme
				this.$emit('change', { enabled: checked === true, id: this.theme.id })
			},
		},
	},

	methods: {
		onToggle() {
			if (this.enforced) {
				return
			}

			if (this.switchType === 'radio') {
				this.checked = true
				return
			}

			// Invert state
			this.checked = !this.checked
		},
	},
}
</script>

<style lang="scss" scoped>
.theming__preview {
	// We make previews on 16/10 screens
	--ratio: 16;

	position: relative;
	display: flex;
	justify-content: flex-start;
	max-width: 800px;

	&,
	* {
		user-select: none;
	}

	&-image {
		flex-basis: calc(16px * var(--ratio));
		flex-shrink: 0;
		height: calc(10px * var(--ratio));
		margin-right: var(--gap);
		cursor: pointer;
		border-radius: var(--border-radius);
		background-repeat: no-repeat;
		background-position: top left;
		background-size: cover;
	}

	&-description {
		display: flex;
		flex-direction: column;

		label {
			padding: 12px 0;
		}
	}

	&--default {
		grid-column: span 2;
	}

	&-warning {
		color: var(--color-warning);
	}
}

@media (max-width: (680px)) {
	.theming__preview {
		flex-direction: column;

		&-image {
			margin: 0;
		}
	}
}

</style>
