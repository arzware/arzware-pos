$(function () {
    "use strict";

    // chart 1

    var ctx = document.getElementById("chart1").getContext("2d");

    var gradientStroke1 = ctx.createLinearGradient(0, 0, 0, 300);
    gradientStroke1.addColorStop(0, "#5b3fd6"); // Arzware violet-deep: sales
    gradientStroke1.addColorStop(1, "#5b3fd6");

    var gradientStroke2 = ctx.createLinearGradient(0, 0, 0, 300);
    gradientStroke2.addColorStop(0, "#ffb23f"); // Arzware saffron: purchases
    gradientStroke2.addColorStop(1, "#ffb23f");

    var myChart = new Chart(ctx, {
        type: "bar",
        data: {
            labels: chartMonths, //From Dashboard page
            datasets: [
                {
                    label: "Purchase",
                    data: chartPurchases,
                    borderColor: gradientStroke2,
                    backgroundColor: gradientStroke2,
                    hoverBackgroundColor: gradientStroke2,
                    pointRadius: 0,
                    fill: false,
                    borderRadius: 20,
                    borderWidth: 0,
                },
                {
                    label: "Sale",
                    data: chartSales, //From Dashboard page
                    borderColor: gradientStroke1,
                    backgroundColor: gradientStroke1,
                    hoverBackgroundColor: gradientStroke1,
                    pointRadius: 0,
                    fill: false,
                    borderRadius: 20,
                    borderWidth: 0,
                },
            ],
        },

        options: {
            maintainAspectRatio: false,
            barPercentage: 0.5,
            categoryPercentage: 0.8,
            plugins: {
                legend: {
                    display: false,
                },
            },
            scales: {
                y: {
                    beginAtZero: true,
                },
            },
        },
    });

    // chart 2

    var ctx = document.getElementById("chart2").getContext("2d");

    var gradientStroke1 = ctx.createLinearGradient(0, 0, 0, 300);
    gradientStroke1.addColorStop(0, "#6d5dfc"); // flat brand colours, no gradients
    gradientStroke1.addColorStop(1, "#6d5dfc");

    var gradientStroke2 = ctx.createLinearGradient(0, 0, 0, 300);
    gradientStroke2.addColorStop(0, "#ffb23f");
    gradientStroke2.addColorStop(1, "#ffb23f");

    var gradientStroke3 = ctx.createLinearGradient(0, 0, 0, 300);
    gradientStroke3.addColorStop(0, "#ff6f5b");
    gradientStroke3.addColorStop(1, "#ff6f5b");

    var gradientStroke4 = ctx.createLinearGradient(0, 0, 0, 300);
    gradientStroke4.addColorStop(0, "#13795b");
    gradientStroke4.addColorStop(1, "#13795b");

    var myChart = new Chart(ctx, {
        type: "doughnut",
        data: {
            labels: serviceNames,
            datasets: [
                {
                    backgroundColor: [
                        gradientStroke1,
                        gradientStroke2,
                        gradientStroke3,
                        gradientStroke4,
                    ],
                    hoverBackgroundColor: [
                        gradientStroke1,
                        gradientStroke2,
                        gradientStroke3,
                        gradientStroke4,
                    ],
                    data: serviceCounts,
                    borderWidth: [1, 1, 1, 1],
                },
            ],
        },
        options: {
            maintainAspectRatio: false,
            cutout: 82,
            plugins: {
                legend: {
                    display: false,
                },
            },
        },
    });
});
