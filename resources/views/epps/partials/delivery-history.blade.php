<section class="epp-delivery-history" aria-labelledby="eppDeliveryHistoryTitle">
    <h3 id="eppDeliveryHistoryTitle">Historial de EPP del trabajador</h3>
    <p data-epp-history-message role="status">Selecciona un trabajador para ver sus EPP registrados.</p>
    <div class="epp-history-list" data-epp-history-list hidden></div>
    <template data-epp-history-detail>
        <div class="epp-mini-kardex epp-history-detail" data-state="ready">
            <div class="epp-mini-kardex-header">
                <span>Última entrega</span>
                <strong data-epp-last-status></strong>
            </div>
            <div class="epp-mini-kardex-content">
                <dl>
                    <div>
                        <dt>Fecha</dt>
                        <dd data-epp-last-date>-</dd>
                    </div>
                    <div>
                        <dt>Cantidad</dt>
                        <dd data-epp-last-quantity>-</dd>
                    </div>
                    <div>
                        <dt>Vence</dt>
                        <dd data-epp-last-expiry>-</dd>
                    </div>
                    <div>
                        <dt>Uso efectivo</dt>
                        <dd data-epp-last-usage>-</dd>
                    </div>
                    <div>
                        <dt>Registrado por</dt>
                        <dd data-epp-last-user>-</dd>
                    </div>
                    <div>
                        <dt>Cierre</dt>
                        <dd data-epp-last-close>-</dd>
                    </div>
                </dl>
                <div class="epp-mini-kardex-progress">
                    <span data-epp-last-progress style="width: 0%"></span>
                </div>
                <div class="epp-mini-kardex-periods" data-epp-last-periods hidden></div>
                <p class="epp-mini-kardex-note" data-epp-last-note hidden></p>
            </div>
        </div>
    </template>
</section>

@once
    @push('styles')
        <style>
            .epp-delivery-form.epp-delivery-modal-form.epp-delivery-modal-history {
                grid-template-columns: minmax(0, 1fr);
            }

            .epp-delivery-modal-history .epp-delivery-editor {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .epp-delivery-modal-history .epp-delivery-attributes {
                grid-column: 1 / -1;
            }

            .epp-delivery-history {
                min-width: 0;
                padding: 12px;
                border: 1px solid #d8e3ef;
                border-radius: 12px;
                background: #f8fafc;
            }

            .epp-delivery-history h3 {
                margin: 0 0 5px;
                color: #0f2544;
                font-size: 14px;
                font-weight: 800;
            }

            .epp-delivery-history p[data-epp-history-message] {
                margin: 0;
                color: #526781;
                font-size: 13px;
            }

            .epp-history-list {
                max-height: 260px;
                overflow: auto;
            }

            .epp-history-list details + details {
                border-top: 1px solid #d8e3ef;
            }

            .epp-history-list summary {
                min-height: 44px;
                padding: 10px 8px;
                color: #0f2544;
                cursor: pointer;
                font-size: 13px;
                overflow-wrap: anywhere;
            }

            .epp-history-list summary:focus-visible {
                outline: 2px solid #0d9488;
                outline-offset: -2px;
                border-radius: 6px;
            }

            .epp-history-list summary time {
                margin-inline-start: 8px;
                color: #526781;
                font-size: 12px;
                white-space: nowrap;
            }

            .epp-history-list [data-epp-history-body] {
                margin: 0 4px 8px;
            }

            .epp-delivery-modal-form .epp-history-detail {
                min-height: 0;
            }

            @media (max-width: 480px) {
                .epp-delivery-modal-history .epp-delivery-editor {
                    grid-template-columns: minmax(0, 1fr);
                }
            }
        </style>
    @endpush
@endonce
