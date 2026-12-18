                <!-- Password & Confirm Grid (shared by Register and Reset Password) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Password -->
                    <div>
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('ពាក្យសម្ងាត់') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                :type="showPass ? 'text' : 'password'"
                                name="password"
                                required
                                minlength="8"
                                maxlength="15"
                                pattern="(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,15}"
                                x-init="validatePassword($el)"
                                @input="document.getElementById('password_error')?.remove(); validatePassword($el)"
                                placeholder="••••••••"
                                autocomplete="new-password"
                                class="w-full px-4 pr-10 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                            >
                            <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" title="Show / Hide Password">
                                <svg x-show="!showPass" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="showPass" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                            </button>
                        </div>
                        <div class="mt-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/60 p-3">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300">{{ __('លក្ខខណ្ឌពាក្យសម្ងាត់') }}</span>
                                <span class="text-[11px] font-mono font-bold transition-colors duration-200"
                                      :class="passwordOk ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'"
                                      x-text="pwCount + '/15'"></span>
                            </div>
                            <ul class="space-y-1">
                                <li class="flex items-center gap-1.5 text-[11px] transition-colors duration-200"
                                    :class="pwLen ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-colors duration-200" :class="pwLen ? 'text-emerald-500' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('8–15 តួអក្សរ') }}</span>
                                </li>
                                <li class="flex items-center gap-1.5 text-[11px] transition-colors duration-200"
                                    :class="pwUpper ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-colors duration-200" :class="pwUpper ? 'text-emerald-500' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('អក្សរធំយ៉ាងតិចមួយ (A–Z)') }}</span>
                                </li>
                                <li class="flex items-center gap-1.5 text-[11px] transition-colors duration-200"
                                    :class="pwLower ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-colors duration-200" :class="pwLower ? 'text-emerald-500' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('អក្សរតូចយ៉ាងតិចមួយ (a–z)') }}</span>
                                </li>
                                <li class="flex items-center gap-1.5 text-[11px] transition-colors duration-200"
                                    :class="pwNumber ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-colors duration-200" :class="pwNumber ? 'text-emerald-500' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('លេខយ៉ាងតិចមួយ (0–9)') }}</span>
                                </li>
                                <li class="flex items-center gap-1.5 text-[11px] transition-colors duration-200"
                                    :class="pwSpecial ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-500 dark:text-slate-400'">
                                    <svg class="w-3.5 h-3.5 shrink-0 transition-colors duration-200" :class="pwSpecial ? 'text-emerald-500' : 'text-slate-400'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ __('សញ្ញាពិសេសយ៉ាងតិចមួយ (@, #, !, $, %)') }}</span>
                                </li>
                            </ul>
                        </div>
                        @error('password')
                            <p id="password_error" class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Confirm Password -->
                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                            {{ __('បញ្ជាក់ពាក្យសម្ងាត់') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="password_confirmation"
                                :type="showConfirm ? 'text' : 'password'"
                                name="password_confirmation"
                                required
                                autocomplete="new-password"
                                x-init="checkMatch()"
                                @input="document.getElementById('password_error')?.remove(); checkMatch()"
                                placeholder="••••••••"
                                class="w-full px-4 pr-10 py-2.5 text-sm bg-slate-50 dark:bg-slate-800/80 border border-slate-300 dark:border-slate-700 rounded-xl text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-600 transition-all shadow-xs"
                            >
                            <button type="button" @click="showConfirm = !showConfirm" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" title="Show / Hide Password">
                                <svg x-show="!showConfirm" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <svg x-show="showConfirm" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18"/></svg>
                            </button>
                        </div>
                        <p x-show="matchState === 'match'" x-cloak class="mt-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                            ✓ {{ __('ពាក្យសម្ងាត់ត្រូវគ្នា') }}
                        </p>
                        <p x-show="matchState === 'mismatch'" x-cloak class="mt-1.5 text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                            ✕ {{ __('ពាក្យសម្ងាត់មិនត្រូវគ្នាឡើយ') }}
                        </p>
                        @error('password_confirmation')
                            <p class="mt-1.5 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
