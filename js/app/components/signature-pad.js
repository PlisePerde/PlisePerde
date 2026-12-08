/*
 * The signature field of the panel (App\Filament\Schemas\SignaturePad), loaded by Filament only where the field is drawn.
 * Published to public/ by `php artisan filament:assets`; it has no imports, so it needs no bundling step.
 */
export default function signaturePad({ state, penWidth, penColor }) {
    return {
        state,
        drawing: false,

        init() {
            this.$watch('state', (value) => {
                if (!value) {
                    this.wipe();
                }
            });
        },

        context() {
            return this.$refs.canvas.getContext('2d');
        },

        point(event) {
            const canvas = this.$refs.canvas;
            const box = canvas.getBoundingClientRect();

            return [(event.clientX - box.left) * (canvas.width / box.width), (event.clientY - box.top) * (canvas.height / box.height)];
        },

        start(event) {
            this.drawing = true;
            this.$refs.canvas.setPointerCapture(event.pointerId);
            this.context().beginPath();
            this.context().moveTo(...this.point(event));
        },

        move(event) {
            if (!this.drawing) {
                return;
            }

            const context = this.context();
            context.lineWidth = penWidth;
            context.lineCap = 'round';
            context.strokeStyle = penColor;
            context.lineTo(...this.point(event));
            context.stroke();
        },

        end() {
            if (!this.drawing) {
                return;
            }

            this.drawing = false;
            this.state = this.$refs.canvas.toDataURL('image/png');
        },

        wipe() {
            this.context().clearRect(0, 0, this.$refs.canvas.width, this.$refs.canvas.height);
        },

        clear() {
            this.wipe();
            this.state = null;
        },
    };
}
