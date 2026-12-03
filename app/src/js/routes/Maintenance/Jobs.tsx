// Copyright (c) 2025 Contributors to the Eclipse Foundation.
//
// See the NOTICE file(s) distributed with this work for additional
// information regarding copyright ownership.
//
// This program and the accompanying materials are made available under the
// terms of the Apache License, Version 2.0 which is available at
// https://www.apache.org/licenses/LICENSE-2.0
//
// SPDX-License-Identifier: Apache-2.0

import { EngineeringOutlined } from "@mui/icons-material";
import React from "react";
import SurfaceTitle from "~app/components/Common/SurfaceTitle";
import Table from "~app/components/Table/components/Table";
import DashboardTileInterface from "~app/definitions/DashboardTileInterface";
import getColumns from "~app/entities/Maintenance/columns";
import getFilters from "~app/entities/Maintenance/filters";

const jobsConfiguration: DashboardTileInterface = {
    title: "jobs",
    to: "/jobs",
    icon: <EngineeringOutlined />,
};

const Jobs = () => {
    const columns = getColumns();
    const filters = getFilters();

    return (
        <>
            <SurfaceTitle
                {...{
                    title: "route.title.maintenance.dashboard",
                    titleTo: "/maintenance/dashboard",
                    subtitle: "route.title.maintenance." + jobsConfiguration.title,
                    icon: jobsConfiguration.icon,
                }}
            />
            <Table
                {...{
                    endpoint: "/maintenance/list",
                    columns,
                    filters,
                    defaultSorting: {
                        createdAt: "desc",
                    },
                }}
            />
        </>
    );
};

export default Jobs;
export { jobsConfiguration };
