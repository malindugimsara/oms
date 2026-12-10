            <!-- VIEW 5: Standalone Rate Calculator -->
            <section id="view-rate-calc" class="view active">
                <div class="card max-w-md">
                    <div class="card-header">
                        <h3>Courier Rate Calculator</h3>
                        <?php if (hasPermission('manage_settings')): ?>
                            <a href="courier-rates.php" class="btn btn-outline-primary btn-sm">&#9881; Edit Rate Slabs</a>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Destination City</label>
                                <select id="calcCityId" class="input"></select>
                            </div>
                            <div class="form-group">
                                <label>Weight (grams)</label>
                                <input type="number" id="calcWeight" class="input" value="1000" min="1">
                            </div>
                            <div class="form-group">
                                <label>COD Amount (LKR)</label>
                                <input type="number" id="calcCod" class="input" value="3500" min="0">
                            </div>
                            <div class="form-group flex-end">
                                <button type="button" class="btn btn-primary" id="btnRunCalc">Calculate Rates</button>
                            </div>
                        </div>
                        <div id="standaloneRatesResult" class="rates-list mt-16"></div>
                    </div>
                </div>
            </section>
