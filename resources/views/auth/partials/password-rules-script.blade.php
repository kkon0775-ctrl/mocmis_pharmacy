<script>
    // Shared real-time password checklist logic used by Register and Reset Password.
    window.omcmisPasswordFields = function () {
        return {
            showPass: false,
            showConfirm: false,
            passwordOk: false,
            pwCount: 0,
            matchState: 'empty',
            pwLen: false,
            pwUpper: false,
            pwLower: false,
            pwNumber: false,
            pwSpecial: false,
            validatePassword(input) {
                const v = input.value || '';
                const len = Array.from(v).length;
                this.pwCount = len;
                this.pwLen = len >= 8 && len <= 15;
                this.pwUpper = /[A-Z]/.test(v);
                this.pwLower = /[a-z]/.test(v);
                this.pwNumber = /[0-9]/.test(v);
                this.pwSpecial = /[\p{Z}\p{S}\p{P}]/u.test(v);
                this.passwordOk = this.pwLen && this.pwUpper && this.pwLower && this.pwNumber && this.pwSpecial;
                this.checkMatch();
            },
            checkMatch() {
                const p = document.getElementById('password')?.value || '';
                const c = document.getElementById('password_confirmation')?.value || '';
                this.matchState = c === '' ? 'empty' : (c === p ? 'match' : 'mismatch');
            }
        };
    };
</script>
