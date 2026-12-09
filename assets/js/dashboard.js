
document.addEventListener('DOMContentLoaded', function () {

    // Check dashboard data
    if (typeof window.dashboardData === 'undefined') {
        return;
    }

    const categories = window.dashboardData.categories || [];
    const departments = window.dashboardData.departments || [];

    // =====================================
    // DONUT CHART - EMPLOYEE CATEGORY
    // =====================================

    
            const categoryCanvas = document.getElementById('categoryChart');

            if (categoryCanvas) {
                new Chart(categoryCanvas, {
                    type: 'doughnut',

                    data: {
                        labels: categories.map(item => item.nama_kategori),

                        datasets: [{
                            data: categories.map(item => Number(item.total)),
                            backgroundColor: [
                                '#3185dc',
                                '#08ad32',
                                '#ffbf36',
                                '#df249d',
                                '#7956c8'
                            ],
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },

                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '65%',

                        plugins: {
                            legend: {
                                position: 'right',
                                labels: {
                                    usePointStyle: true,
                                    padding: 18
                                }
                            }
                        }
                    },

                    plugins: [{
                        id: 'centerText',

                        afterDraw(chart) {
                            const { ctx, chartArea } = chart;

                            if (!chartArea) return;

                            // const total = categories.reduce(
                            //     (sum, item) => sum + Number(item.total),
                            //     0
                            // );

                            const total = Number(window.dashboardData.totalStaff);

                            const centerX = (chartArea.left + chartArea.right) / 2;
                            const centerY = (chartArea.top + chartArea.bottom) / 2;

                            ctx.save();
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'middle';

                            ctx.font = 'bold 28px Arial';
                            ctx.fillStyle = '#26384d';
                            ctx.fillText(total, centerX, centerY - 8);

                            ctx.font = '12px Arial';
                            ctx.fillStyle = '#777777';
                            ctx.fillText('Pekerja', centerX, centerY + 17);

                            ctx.restore();
                        }
                    }]
                });
            }


    // =====================================
    // BAR CHART - EMPLOYEE DEPARTMENT
    // =====================================

    // const departmentCanvas = document.getElementById('departmentChart');

    // if (departmentCanvas) {
    //     new Chart(departmentCanvas, {
    //         type: 'bar',

    //         data: {
    //             labels: departments.map(item => item.nama_bahagian),

    //             datasets: [{
    //                 label: 'Jumlah Pekerja',
    //                 data: departments.map(item => Number(item.total)),
    //                 backgroundColor: '#4a90e2',
    //                 borderRadius: 3
    //             }]
    //         },

    //         options: {
    //             responsive: true,
    //             maintainAspectRatio: false,

    //             plugins: {
    //                 legend: {
    //                     display: false
    //                 }
    //             },

    //             scales: {
    //                 y: {
    //                     beginAtZero: true,
    //                     ticks: {
    //                         precision: 0
    //                     }
    //                 }
    //             }
    //         }
    //     });
    // }


    const departmentCanvas = document.getElementById('departmentChart');

    if (departmentCanvas) {
        new Chart(departmentCanvas, {
            type: 'bar',

            data: {
                //labels: departments.map(item => item.nama_bahagian),
                labels: departments.map(item =>
                    item.nama_bahagian.replace(/^Bahagian\s+/, '')
                ),
                
                datasets: [{
                    label: 'Jumlah Pekerja',
                    data: departments.map(item => Number(item.total)),
                    backgroundColor: '#4a90e2',
                    borderRadius: 5,
                    barThickness: 22
                }]
            },

            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,

                layout: {
                    padding: {
                        left: 10,
                        right: 15
                    }
                },

                plugins: {
                    legend: {
                        display: false
                    }
                },

                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0,
                            stepSize: 1
                        }
                    },
                    y: {
                        ticks: {
                            autoSkip: false,
                            font: {
                                size: 10
                            },
                            padding: 5
                        }
                    }
                }
            }
        });
    }


});
